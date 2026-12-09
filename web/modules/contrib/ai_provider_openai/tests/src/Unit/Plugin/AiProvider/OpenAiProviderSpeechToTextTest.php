<?php

namespace Drupal\Tests\ai_provider_openai\Unit\Plugin\AiProvider;

use Drupal\ai\Exception\AiQuotaException;
use Drupal\ai\Exception\AiRateLimitException;
use Drupal\ai\OperationType\GenericType\AudioFile;
use Drupal\ai\OperationType\SpeechToText\SpeechToTextInput;
use Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider;
use Drupal\Core\File\FileSystemInterface;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use OpenAI\Exceptions\RateLimitException as OpenAiRateLimitException;
use OpenAI\Factory;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for OpenAiProvider::speechToText().
 *
 * Uses a real OpenAI client backed by a mocked Guzzle handler so the SDK's
 * request/response handling is exercised without network access. The file
 * system is mocked with a callback that writes the audio binary to a real
 * temporary file, because the provider passes the upload as a file resource.
 *
 * @group ai_provider_openai
 * @coversDefaultClass \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
 */
class OpenAiProviderSpeechToTextTest extends TestCase {

  /**
   * The captured request/response history of the mock transport.
   *
   * @var array
   */
  private array $history = [];

  /**
   * Temporary files written by the file system mock, cleaned up in tearDown.
   *
   * @var string[]
   */
  private array $tempFiles = [];

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    foreach ($this->tempFiles as $path) {
      if (file_exists($path)) {
        unlink($path);
      }
    }
    parent::tearDown();
  }

  /**
   * Builds an OpenAiProvider whose client returns the queued HTTP responses.
   *
   * @param \GuzzleHttp\Psr7\Response[] $responses
   *   Canned HTTP responses, consumed in order.
   * @param array $configuration
   *   The provider configuration (language, prompt, temperature, ...).
   *
   * @return \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
   *   The provider with a mocked client, file system and stubbed loadClient().
   */
  private function provider(array $responses, array $configuration = []): OpenAiProvider {
    $this->history = [];
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($this->history));
    $guzzle = new GuzzleClient(['handler' => $stack]);
    $client = (new Factory())->withApiKey('test-key')->withHttpClient($guzzle)->make();

    $provider = $this->getMockBuilder(OpenAiProvider::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['loadClient'])
      ->getMock();
    // loadClient() is a no-op so the injected client is preserved.
    $provider->method('loadClient')->willReturnCallback(fn() => NULL);

    // The provider saves the binary to a temporary file and passes it to the
    // SDK as a file resource, so the mock writes real files on disk.
    $file_system = $this->createMock(FileSystemInterface::class);
    $file_system->method('saveData')->willReturnCallback(function ($data, $destination) {
      $path = tempnam(sys_get_temp_dir(), 'speech_to_text_test_');
      file_put_contents($path, $data);
      $this->tempFiles[] = $path;
      return $path;
    });

    $ref = new \ReflectionObject($provider);
    // The moderation flag is set explicitly so getClient() never tries to
    // read it from the (unavailable) config factory.
    foreach (['client' => $client, 'moderation' => FALSE, 'fileSystem' => $file_system] as $name => $value) {
      $property = $ref->getProperty($name);
      $property->setAccessible(TRUE);
      $property->setValue($provider, $value);
    }
    $provider->setConfiguration($configuration);
    return $provider;
  }

  /**
   * Builds a canned transcription HTTP response.
   */
  private function transcriptionResponse(string $text, array $extra = []): Response {
    return new Response(200, ['Content-Type' => 'application/json'], json_encode(['text' => $text] + $extra));
  }

  /**
   * Builds an OpenAI error HTTP response with the given message and status.
   */
  private function errorResponse(int $status, string $message): Response {
    return new Response($status, ['Content-Type' => 'application/json'], json_encode([
      'error' => [
        'message' => $message,
        'type' => 'invalid_request_error',
        'code' => NULL,
      ],
    ]));
  }

  /**
   * Returns the multipart body of the last request sent to OpenAI.
   *
   * @return string
   *   The raw multipart request body.
   */
  private function sentMultipartBody(): string {
    $this->assertNotEmpty($this->history, 'A request was sent to OpenAI.');
    $request = end($this->history)['request'];
    $this->assertSame('POST', $request->getMethod());
    $this->assertStringEndsWith('/audio/transcriptions', $request->getUri()->getPath());
    return (string) $request->getBody();
  }

  /**
   * Extracts the value of a plain multipart form field from a request body.
   *
   * @param string $body
   *   The raw multipart request body.
   * @param string $name
   *   The form field name.
   *
   * @return string|null
   *   The field value, or NULL if the field is not present.
   */
  private function multipartField(string $body, string $name): ?string {
    if (preg_match('/name="' . $name . '"\r\n\r\n(.*?)\r\n--/s', $body, $matches)) {
      return $matches[1];
    }
    return NULL;
  }

  /**
   * A successful call returns the transcribed text.
   *
   * @covers ::speechToText
   */
  public function testHappyPathJsonResponse(): void {
    $fixture = $this->audioFixture('mp3');
    $provider = $this->provider([
      $this->transcriptionResponse('Hello from Whisper.'),
    ], ['response_format' => 'json']);

    $output = $provider->speechToText($fixture, 'whisper-1');

    $this->assertSame('Hello from Whisper.', $output->getNormalized());

    $body = $this->sentMultipartBody();
    $this->assertSame('whisper-1', $this->multipartField($body, 'model'));
    $this->assertSame('json', $this->multipartField($body, 'response_format'));
    // The uploaded file part carries the audio binary.
    $this->assertStringContainsString($fixture, $body);
  }

  /**
   * A verbose_json response is parsed for its text field.
   *
   * @covers ::speechToText
   */
  public function testVerboseJsonResponse(): void {
    $provider = $this->provider([
      $this->transcriptionResponse('Verbose hello.', [
        'task' => 'transcribe',
        'language' => 'english',
        'duration' => 1.5,
        'segments' => [],
        'words' => [],
      ]),
    ], ['response_format' => 'verbose_json']);

    $output = $provider->speechToText($this->audioFixture('mp3'), 'whisper-1');

    $this->assertSame('Verbose hello.', $output->getNormalized());
    $this->assertSame('verbose_json', $this->multipartField($this->sentMultipartBody(), 'response_format'));
  }

  /**
   * Audio binaries of every supported container are uploaded unchanged.
   *
   * @covers ::speechToText
   * @dataProvider audioFormatProvider
   */
  public function testAudioFormatIsUploaded(string $format): void {
    $fixture = $this->audioFixture($format);
    $provider = $this->provider([
      $this->transcriptionResponse('Transcribed ' . $format),
    ]);

    $output = $provider->speechToText($fixture, 'whisper-1');

    $this->assertSame('Transcribed ' . $format, $output->getNormalized());
    $this->assertStringContainsString($fixture, $this->sentMultipartBody());
  }

  /**
   * Provides the audio input formats supported by the Whisper endpoint.
   */
  public static function audioFormatProvider(): array {
    return [
      ['mp3'],
      ['wav'],
      ['m4a'],
      ['webm'],
    ];
  }

  /**
   * Returns a small inline fixture carrying the given format's magic bytes.
   *
   * The provider never inspects the input audio, so the fixtures only need
   * the identifying headers of each container.
   */
  private function audioFixture(string $format): string {
    return match ($format) {
      // MPEG-1 Layer III frame sync header.
      'mp3' => "\xFF\xFB\x90\x00" . str_repeat("\x00", 256),
      // RIFF/WAVE header with a single 8-bit mono channel. The format
      // chunk marker is hex-escaped to keep spell-checkers happy.
      'wav' => 'RIFF' . pack('V', 36) . "WAVE\x66\x6d\x74\x20" . pack('V', 16) . pack('vvVVvv', 1, 1, 8000, 8000, 1, 8) . 'data' . pack('V', 0),
      // ISO base media file-type box for Apple audio (markers hex-escaped
      // for spell-checkers).
      'm4a' => "\x00\x00\x00\x18\x66\x74\x79\x70M4A \x00\x00\x00\x00M4A \x69\x73\x6f\x6d" . str_repeat("\x00", 64),
      // WebM container header.
      'webm' => "\x1A\x45\xDF\xA3\x93\x42\x82\x88webm" . str_repeat("\x00", 64),
      default => throw new \InvalidArgumentException('Unknown audio format ' . $format),
    };
  }

  /**
   * Language, prompt and temperature configuration reach the HTTP request.
   *
   * @covers ::speechToText
   */
  public function testParametersAreForwarded(): void {
    $provider = $this->provider([
      $this->transcriptionResponse('Forwarded.'),
    ], [
      'language' => 'en',
      'prompt' => 'The audio is about Drupal.',
      'temperature' => 0.3,
    ]);

    $provider->speechToText($this->audioFixture('mp3'), 'whisper-1');

    $body = $this->sentMultipartBody();
    $this->assertSame('en', $this->multipartField($body, 'language'));
    $this->assertSame('The audio is about Drupal.', $this->multipartField($body, 'prompt'));
    $this->assertSame('0.3', $this->multipartField($body, 'temperature'));
  }

  /**
   * An empty audio input is passed through to the API as-is.
   *
   * @covers ::speechToText
   */
  public function testEmptyAudioInputIsPassedThrough(): void {
    $provider = $this->provider([
      $this->transcriptionResponse(''),
    ]);

    $output = $provider->speechToText('', 'whisper-1');

    $this->assertSame('', $output->getNormalized());
    // The request was still sent, with an empty file part.
    $body = $this->sentMultipartBody();
    $this->assertNotNull($this->multipartField($body, 'model'));
    $this->assertMatchesRegularExpression('/name="file"; filename=/', $body);
  }

  /**
   * A SpeechToTextInput object is normalized to the same upload as a string.
   *
   * @covers ::speechToText
   */
  public function testSpeechToTextInputObjectIsNormalized(): void {
    $fixture = $this->audioFixture('mp3');
    $provider = $this->provider([
      $this->transcriptionResponse('Object input.'),
    ]);

    $input = new SpeechToTextInput(new AudioFile($fixture, 'audio/mpeg', 'test.mp3'));
    $output = $provider->speechToText($input, 'whisper-1');

    $this->assertSame('Object input.', $output->getNormalized());
    $this->assertStringContainsString($fixture, $this->sentMultipartBody());
  }

  /**
   * A quota exceeded API error becomes an AiQuotaException.
   *
   * @covers ::speechToText
   */
  public function testQuotaErrorThrowsAiQuotaException(): void {
    $provider = $this->provider([
      $this->errorResponse(400, 'You exceeded your current quota; check your plan and billing details.'),
    ]);

    $this->expectException(AiQuotaException::class);
    $provider->speechToText($this->audioFixture('mp3'), 'whisper-1');
  }

  /**
   * A "Request too large" API error becomes an AiRateLimitException.
   *
   * @covers ::speechToText
   */
  public function testRequestTooLargeThrowsAiRateLimitException(): void {
    $provider = $this->provider([
      $this->errorResponse(400, 'Request too large for model whisper-1.'),
    ]);

    $this->expectException(AiRateLimitException::class);
    $provider->speechToText($this->audioFixture('mp3'), 'whisper-1');
  }

  /**
   * An HTTP 429 response surfaces the SDK rate limit exception to the caller.
   *
   * The SDK short-circuits 429 responses into its own RateLimitException,
   * whose message does not match the provider's string-based detection, so it
   * propagates unchanged.
   *
   * @covers ::speechToText
   */
  public function testHttp429SurfacesSdkRateLimitException(): void {
    $provider = $this->provider([
      $this->errorResponse(429, 'Rate limit reached for requests.'),
    ]);

    $this->expectException(OpenAiRateLimitException::class);
    $provider->speechToText($this->audioFixture('mp3'), 'whisper-1');
  }

}
