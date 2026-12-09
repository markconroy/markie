<?php

namespace Drupal\Tests\ai_provider_openai\Unit\Plugin\AiProvider;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\ai\Exception\AiQuotaException;
use Drupal\ai\Exception\AiRateLimitException;
use Drupal\ai\Exception\AiResponseErrorException;
use Drupal\ai\Exception\AiUnsafePromptException;
use Drupal\ai\OperationType\GenericType\AudioFile;
use Drupal\ai\OperationType\TextToSpeech\TextToSpeechInput;
use Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use OpenAI\Exceptions\RateLimitException as OpenAiRateLimitException;
use OpenAI\Factory;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for OpenAiProvider::textToSpeech().
 *
 * Uses a real OpenAI client backed by a mocked Guzzle handler so the SDK's
 * request/response handling is exercised without network access.
 *
 * @group ai_provider_openai
 * @coversDefaultClass \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
 */
class OpenAiProviderTextToSpeechTest extends TestCase {

  /**
   * The captured request/response history of the mock transport.
   *
   * @var array
   */
  private array $history = [];

  /**
   * Builds an OpenAiProvider whose client returns the queued HTTP responses.
   *
   * @param \GuzzleHttp\Psr7\Response[] $responses
   *   Canned HTTP responses, consumed in order.
   * @param array $configuration
   *   The provider configuration (voice, response_format, ...).
   * @param bool $moderation
   *   Whether the provider runs a moderation check before the speech call.
   *
   * @return \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
   *   The provider with a mocked client and stubbed loadClient().
   */
  private function provider(array $responses, array $configuration = [], bool $moderation = FALSE): OpenAiProvider {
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

    $ref = new \ReflectionObject($provider);
    // The moderation flag is always set explicitly so getClient() never
    // tries to read it from the (unavailable) config factory.
    foreach (['client' => $client, 'moderation' => $moderation] as $name => $value) {
      $property = $ref->getProperty($name);
      $property->setAccessible(TRUE);
      $property->setValue($provider, $value);
    }
    // Empty configuration, so the moderation check uses the default model.
    $config_factory = $this->createMock(ConfigFactoryInterface::class);
    $config_factory->method('get')->willReturn($this->createMock(ImmutableConfig::class));
    $property = $ref->getProperty('configFactory');
    $property->setAccessible(TRUE);
    $property->setValue($provider, $config_factory);
    $provider->setConfiguration($configuration);
    return $provider;
  }

  /**
   * Returns a minimal binary that finfo detects as audio/mpeg.
   *
   * An MPEG-1 Layer III frame sync header followed by padding is enough for
   * the mime detection in textToSpeech() to accept the payload as audio.
   */
  private function mp3Fixture(): string {
    return "\xFF\xFB\x90\x00" . str_repeat("\x00", 256);
  }

  /**
   * Builds a canned speech HTTP response with the given binary body.
   */
  private function speechResponse(string $body): Response {
    return new Response(200, ['Content-Type' => 'audio/mpeg'], $body);
  }

  /**
   * Builds a moderation HTTP response from a flagged boolean.
   */
  private function moderationResponse(bool $flagged): Response {
    return new Response(200, ['Content-Type' => 'application/json'], json_encode([
      'id' => 'test-id',
      'model' => 'omni-moderation-latest',
      'results' => [
        [
          'flagged' => $flagged,
          'categories' => [],
          'category_scores' => [],
        ],
      ],
    ]));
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
   * Returns the decoded JSON payload of the last request sent to OpenAI.
   *
   * @return array
   *   The decoded JSON request body.
   */
  private function sentPayload(): array {
    $this->assertNotEmpty($this->history, 'A request was sent to OpenAI.');
    $request = end($this->history)['request'];
    $this->assertSame('POST', $request->getMethod());
    $this->assertStringEndsWith('/audio/speech', $request->getUri()->getPath());
    return json_decode((string) $request->getBody(), TRUE);
  }

  /**
   * A successful call returns the audio binary in an AudioFile.
   *
   * @covers ::textToSpeech
   */
  public function testHappyPathReturnsAudioFile(): void {
    $fixture = $this->mp3Fixture();
    $provider = $this->provider([$this->speechResponse($fixture)], [
      'voice' => 'nova',
      'response_format' => 'mp3',
    ]);

    $output = $provider->textToSpeech('Once upon a time in London.', 'tts-1-hd');

    $payload = $this->sentPayload();
    $this->assertSame('tts-1-hd', $payload['model']);
    $this->assertSame('Once upon a time in London.', $payload['input']);
    $this->assertSame('nova', $payload['voice']);
    $this->assertSame('mp3', $payload['response_format']);

    $audio = $output->getNormalized();
    $this->assertCount(1, $audio);
    $this->assertInstanceOf(AudioFile::class, $audio[0]);
    $this->assertSame($fixture, $audio[0]->getBinary());
    $this->assertSame('audio/mpeg', $audio[0]->getMimeType());
    $this->assertSame('openai.mp3', $audio[0]->getFilename());
  }

  /**
   * A TextToSpeechInput object is normalized to the same request as a string.
   *
   * @covers ::textToSpeech
   */
  public function testTextToSpeechInputObjectIsNormalized(): void {
    $provider = $this->provider([$this->speechResponse($this->mp3Fixture())]);

    $provider->textToSpeech(new TextToSpeechInput('Hello object input.'), 'tts-1-hd');

    $this->assertSame('Hello object input.', $this->sentPayload()['input']);
  }

  /**
   * Every voice offered by the module is forwarded to the speech endpoint.
   *
   * The list mirrors the voice options in definitions/api_defaults.yml.
   *
   * @covers ::textToSpeech
   * @dataProvider voiceProvider
   */
  public function testVoiceIsForwarded(string $voice): void {
    $provider = $this->provider([$this->speechResponse($this->mp3Fixture())], [
      'voice' => $voice,
    ]);

    $provider->textToSpeech('Testing voices.', 'tts-1-hd');

    $this->assertSame($voice, $this->sentPayload()['voice']);
  }

  /**
   * Provides the eleven voices listed in definitions/api_defaults.yml.
   */
  public static function voiceProvider(): array {
    return [
      ['alloy'],
      ['ash'],
      ['ballad'],
      ['coral'],
      ['echo'],
      ['fable'],
      ['nova'],
      ['onyx'],
      ['sage'],
      ['shimmer'],
      ['verse'],
    ];
  }

  /**
   * The requested response format is forwarded to the speech endpoint.
   *
   * Only the request side is asserted: the returned AudioFile is always
   * labeled audio/mpeg regardless of the requested format (a known issue,
   * tracked separately).
   *
   * @covers ::textToSpeech
   * @dataProvider responseFormatProvider
   */
  public function testResponseFormatIsForwarded(string $format): void {
    // Raw PCM has no header the mime check can detect, so it is skipped by
    // the provider; every other format must still look like audio.
    $body = $format === 'pcm' ? random_bytes(128) : $this->mp3Fixture();
    $provider = $this->provider([$this->speechResponse($body)], [
      'voice' => 'alloy',
      'response_format' => $format,
    ]);

    $output = $provider->textToSpeech('Testing formats.', 'tts-1-hd');

    $this->assertSame($format, $this->sentPayload()['response_format']);
    $this->assertCount(1, $output->getNormalized());
  }

  /**
   * Provides the non-default response formats of definitions/api_defaults.yml.
   */
  public static function responseFormatProvider(): array {
    return [
      ['opus'],
      ['aac'],
      ['flac'],
      ['wav'],
      ['pcm'],
    ];
  }

  /**
   * A quota exceeded API error becomes an AiQuotaException.
   *
   * @covers ::textToSpeech
   */
  public function testQuotaErrorThrowsAiQuotaException(): void {
    $provider = $this->provider([
      $this->errorResponse(400, 'You exceeded your current quota; check your plan and billing details.'),
    ]);

    $this->expectException(AiQuotaException::class);
    $provider->textToSpeech('Quota test.', 'tts-1-hd');
  }

  /**
   * A "Request too large" API error becomes an AiRateLimitException.
   *
   * @covers ::textToSpeech
   */
  public function testRequestTooLargeThrowsAiRateLimitException(): void {
    $provider = $this->provider([
      $this->errorResponse(400, 'Request too large for model tts-1-hd.'),
    ]);

    $this->expectException(AiRateLimitException::class);
    $provider->textToSpeech('Rate limit test.', 'tts-1-hd');
  }

  /**
   * An HTTP 429 response surfaces the SDK rate limit exception to the caller.
   *
   * The SDK short-circuits 429 responses into its own RateLimitException,
   * whose message does not match the provider's string-based detection, so it
   * propagates unchanged.
   *
   * @covers ::textToSpeech
   */
  public function testHttp429SurfacesSdkRateLimitException(): void {
    $provider = $this->provider([
      $this->errorResponse(429, 'Rate limit reached for requests.'),
    ]);

    $this->expectException(OpenAiRateLimitException::class);
    $provider->textToSpeech('Rate limit test.', 'tts-1-hd');
  }

  /**
   * A non-audio response body is rejected as invalid audio data.
   *
   * @covers ::textToSpeech
   */
  public function testNonAudioResponseThrowsAiResponseErrorException(): void {
    $provider = $this->provider([
      new Response(200, ['Content-Type' => 'text/plain'], 'This is not audio data.'),
    ]);

    $this->expectException(AiResponseErrorException::class);
    $this->expectExceptionMessage('The returned data is not valid audio data.');
    $provider->textToSpeech('Malformed response test.', 'tts-1-hd');
  }

  /**
   * A flagged input is rejected before the speech endpoint is called.
   *
   * @covers ::textToSpeech
   * @covers ::moderationEndpoints
   */
  public function testFlaggedInputThrowsBeforeSpeechCall(): void {
    $provider = $this->provider([
      $this->moderationResponse(TRUE),
    ], [], TRUE);

    try {
      $provider->textToSpeech('Unsafe content.', 'tts-1-hd');
      $this->fail('An AiUnsafePromptException should have been thrown.');
    }
    catch (AiUnsafePromptException $e) {
      // Only the moderation request was made, never the speech request.
      $this->assertCount(1, $this->history);
      $this->assertStringEndsWith('/moderations', $this->history[0]['request']->getUri()->getPath());
    }
  }

  /**
   * The skip_moderation tag bypasses moderation for the speech call.
   *
   * @covers ::textToSpeech
   * @covers ::moderationEndpoints
   */
  public function testSkipModerationTagBypassesModeration(): void {
    // Only a speech response is queued; if moderation ran it would consume
    // this (wrong) response and fail, so success proves it was skipped.
    $provider = $this->provider([
      $this->speechResponse($this->mp3Fixture()),
    ], [], TRUE);

    $output = $provider->textToSpeech('Moderation skipped.', 'tts-1-hd', ['skip_moderation']);

    $this->assertCount(1, $output->getNormalized());
    $this->assertStringEndsWith('/audio/speech', $this->history[0]['request']->getUri()->getPath());
  }

}
