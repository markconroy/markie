<?php

namespace Drupal\Tests\ai_provider_openai\Kernel;

use Drupal\ai\Exception\AiQuotaException;
use Drupal\ai\OperationType\GenericType\AudioFile;
use Drupal\ai\OperationType\TextToSpeech\TextToSpeechInput;
use Drupal\KernelTests\KernelTestBase;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

/**
 * Tests the text to speech operation against the OpenAI audio endpoint.
 *
 * The OpenAI client is built over a mock HTTP transport so the outgoing
 * request payload and the response parsing can be asserted without network
 * access.
 *
 * @group ai_provider_openai
 *
 * @coversDefaultClass \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
 */
class OpenAiTextToSpeechTest extends KernelTestBase {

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
    // Disable moderation so the speech call does not require a moderation
    // round-trip through the mock transport.
    $this->config('ai_provider_openai.settings')->set('moderation', FALSE)->save();
  }

  /**
   * Creates an OpenAI provider backed by a mock transport.
   *
   * @param \GuzzleHttp\Psr7\Response $response
   *   The canned HTTP response the speech endpoint should return.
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
   * Returns the decoded payload of the request sent to the speech endpoint.
   *
   * @return array
   *   The decoded JSON request body.
   */
  protected function sentPayload(): array {
    $this->assertNotEmpty($this->history, 'A request was sent to OpenAI.');
    $request = $this->history[0]['request'];
    $this->assertSame('POST', $request->getMethod());
    $this->assertStringEndsWith('/audio/speech', $request->getUri()->getPath());
    return json_decode((string) $request->getBody(), TRUE);
  }

  /**
   * Returns a minimal binary that finfo detects as audio/mpeg.
   */
  protected function mp3Fixture(): string {
    // An MPEG-1 Layer III frame sync header followed by padding.
    return "\xFF\xFB\x90\x00" . str_repeat("\x00", 256);
  }

  /**
   * The request carries model, input, voice and format; the audio is parsed.
   *
   * @covers ::textToSpeech
   */
  public function testTextToSpeechRequestAndOutput(): void {
    $fixture = $this->mp3Fixture();
    $provider = $this->providerWithResponse(new Response(200, ['Content-Type' => 'audio/mpeg'], $fixture));
    $provider->setConfiguration([
      'voice' => 'nova',
      'response_format' => 'mp3',
    ]);

    $output = $provider->textToSpeech(new TextToSpeechInput('Once upon a time in London.'), 'tts-1-hd');

    $payload = $this->sentPayload();
    $this->assertSame('tts-1-hd', $payload['model']);
    $this->assertSame('Once upon a time in London.', $payload['input']);
    $this->assertSame('nova', $payload['voice']);
    $this->assertSame('mp3', $payload['response_format']);

    $audio = $output->getNormalized();
    $this->assertCount(1, $audio);
    $this->assertInstanceOf(AudioFile::class, $audio[0]);
    $this->assertSame($fixture, $audio[0]->getBinary());
  }

  /**
   * Every voice offered by the module is forwarded to the speech endpoint.
   *
   * The list mirrors the voice options in definitions/api_defaults.yml.
   *
   * @covers ::textToSpeech
   */
  public function testTextToSpeechForwardsAllVoices(): void {
    $voices = ['alloy', 'ash', 'ballad', 'coral', 'echo', 'fable', 'nova', 'onyx', 'sage', 'shimmer', 'verse'];
    foreach ($voices as $voice) {
      $provider = $this->providerWithResponse(new Response(200, ['Content-Type' => 'audio/mpeg'], $this->mp3Fixture()));
      $provider->setConfiguration(['voice' => $voice]);
      $provider->textToSpeech('Testing voices.', 'tts-1-hd');
      $this->assertSame($voice, $this->sentPayload()['voice']);
    }
  }

  /**
   * The requested response format is forwarded to the speech endpoint.
   *
   * Only the request side is asserted: the returned AudioFile is always
   * labeled audio/mpeg regardless of the requested format (a known issue,
   * tracked separately).
   *
   * @covers ::textToSpeech
   */
  public function testTextToSpeechForwardsResponseFormats(): void {
    foreach (['opus', 'aac', 'flac', 'wav', 'pcm'] as $format) {
      // Raw PCM has no header the mime check can detect, so it is skipped by
      // the provider; every other format must still look like audio.
      $body = $format === 'pcm' ? random_bytes(128) : $this->mp3Fixture();
      $provider = $this->providerWithResponse(new Response(200, ['Content-Type' => 'audio/mpeg'], $body));
      $provider->setConfiguration([
        'voice' => 'alloy',
        'response_format' => $format,
      ]);
      $output = $provider->textToSpeech('Testing formats.', 'tts-1-hd');
      $this->assertSame($format, $this->sentPayload()['response_format']);
      $this->assertCount(1, $output->getNormalized());
    }
  }

  /**
   * A quota exceeded API error becomes an AiQuotaException.
   *
   * @covers ::textToSpeech
   */
  public function testTextToSpeechQuotaErrorSurfaces(): void {
    $provider = $this->providerWithResponse(new Response(400, ['Content-Type' => 'application/json'], json_encode([
      'error' => [
        'message' => 'You exceeded your current quota; check your plan and billing details.',
        'type' => 'insufficient_quota',
        'code' => NULL,
      ],
    ])));

    $this->expectException(AiQuotaException::class);
    $provider->textToSpeech('Quota test.', 'tts-1-hd');
  }

}
