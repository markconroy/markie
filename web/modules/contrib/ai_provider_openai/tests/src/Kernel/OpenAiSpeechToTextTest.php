<?php

namespace Drupal\Tests\ai_provider_openai\Kernel;

use Drupal\ai\Exception\AiQuotaException;
use Drupal\ai\OperationType\GenericType\AudioFile;
use Drupal\ai\OperationType\SpeechToText\SpeechToTextInput;
use Drupal\KernelTests\KernelTestBase;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

/**
 * Tests the speech to text operation against the OpenAI audio endpoint.
 *
 * The OpenAI client is built over a mock HTTP transport so the outgoing
 * multipart request and the response parsing can be asserted without network
 * access. The provider uses the real Drupal file system service to stage the
 * audio upload, exercising the full temporary file flow.
 *
 * @group ai_provider_openai
 *
 * @coversDefaultClass \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
 */
class OpenAiSpeechToTextTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'key',
    'file',
    'system',
    'user',
    'ai',
    'ai_provider_openai',
  ];

  /**
   * The captured request/response history of the mock transport.
   *
   * @var array
   */
  protected array $history = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['ai_provider_openai']);
  }

  /**
   * Creates an OpenAI provider backed by a mock transport.
   *
   * @param \GuzzleHttp\Psr7\Response $response
   *   The canned HTTP response the transcriptions endpoint should return.
   *
   * @return \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
   *   The provider instance.
   */
  protected function providerWithResponse(Response $response) {
    // The provider manager returns a ProviderProxy; unwrap it to reach the
    // real plugin whose HTTP client we replace.
    $provider = $this->container->get('ai.provider')->createInstance('openai')->getPlugin();

    $this->history = [];
    $stack = HandlerStack::create(new MockHandler([$response]));
    $stack->push(Middleware::history($this->history));
    $guzzle = new GuzzleClient(['handler' => $stack]);

    // Inject the mock HTTP client and a dummy key so a real OpenAI\Client is
    // built over the mock transport (no network, no real credentials).
    $this->setProtected($provider, 'httpClient', $guzzle);
    $this->setProtected($provider, 'apiKey', 'test-key');
    return $provider;
  }

  /**
   * Sets a protected property on an object.
   */
  protected function setProtected(object $object, string $property, mixed $value): void {
    $reflection = new \ReflectionProperty($object, $property);
    $reflection->setAccessible(TRUE);
    $reflection->setValue($object, $value);
  }

  /**
   * Returns the multipart body of the last transcriptions request.
   *
   * @return string
   *   The raw multipart request body.
   */
  protected function sentMultipartBody(): string {
    $this->assertNotEmpty($this->history, 'A request was sent to OpenAI.');
    $request = $this->history[0]['request'];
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
  protected function multipartField(string $body, string $name): ?string {
    if (preg_match('/name="' . $name . '"\r\n\r\n(.*?)\r\n--/s', $body, $matches)) {
      return $matches[1];
    }
    return NULL;
  }

  /**
   * Returns a small inline fixture with the MP3 frame sync header.
   */
  protected function mp3Fixture(): string {
    return "\xFF\xFB\x90\x00" . str_repeat("\x00", 256);
  }

  /**
   * A successful call uploads the audio and returns the transcribed text.
   *
   * @covers ::speechToText
   */
  public function testSpeechToTextHappyPath(): void {
    $provider = $this->providerWithResponse(new Response(200, ['Content-Type' => 'application/json'], json_encode([
      'text' => 'Hello from Whisper.',
    ])));
    $provider->setConfiguration(['response_format' => 'json']);

    $input = new SpeechToTextInput(new AudioFile($this->mp3Fixture(), 'audio/mpeg', 'test.mp3'));
    $output = $provider->speechToText($input, 'whisper-1');

    $this->assertSame('Hello from Whisper.', $output->getNormalized());

    $body = $this->sentMultipartBody();
    $this->assertSame('whisper-1', $this->multipartField($body, 'model'));
    $this->assertSame('json', $this->multipartField($body, 'response_format'));
    // The uploaded file part carries the audio binary.
    $this->assertStringContainsString($this->mp3Fixture(), $body);
  }

  /**
   * Language, prompt and temperature configuration reach the HTTP request.
   *
   * @covers ::speechToText
   */
  public function testSpeechToTextParametersAreForwarded(): void {
    $provider = $this->providerWithResponse(new Response(200, ['Content-Type' => 'application/json'], json_encode([
      'task' => 'transcribe',
      'language' => 'english',
      'duration' => 1.5,
      'segments' => [],
      'words' => [],
      'text' => 'Forwarded.',
    ])));
    $provider->setConfiguration([
      'language' => 'en',
      'prompt' => 'The audio is about Drupal.',
      'temperature' => 0.3,
      'response_format' => 'verbose_json',
    ]);

    $output = $provider->speechToText($this->mp3Fixture(), 'whisper-1');

    $this->assertSame('Forwarded.', $output->getNormalized());

    $body = $this->sentMultipartBody();
    $this->assertSame('en', $this->multipartField($body, 'language'));
    $this->assertSame('The audio is about Drupal.', $this->multipartField($body, 'prompt'));
    $this->assertSame('0.3', $this->multipartField($body, 'temperature'));
    $this->assertSame('verbose_json', $this->multipartField($body, 'response_format'));
  }

  /**
   * A quota exceeded API error becomes an AiQuotaException.
   *
   * @covers ::speechToText
   */
  public function testSpeechToTextQuotaErrorSurfaces(): void {
    $provider = $this->providerWithResponse(new Response(400, ['Content-Type' => 'application/json'], json_encode([
      'error' => [
        'message' => 'You exceeded your current quota; check your plan and billing details.',
        'type' => 'insufficient_quota',
        'code' => NULL,
      ],
    ])));

    $this->expectException(AiQuotaException::class);
    $provider->speechToText($this->mp3Fixture(), 'whisper-1');
  }

}
