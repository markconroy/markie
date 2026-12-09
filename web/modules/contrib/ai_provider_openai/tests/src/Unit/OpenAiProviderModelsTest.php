<?php

declare(strict_types=1);

namespace Drupal\Tests\ai_provider_openai\Unit;

use Drupal\Core\Cache\NullBackend;
use Drupal\Tests\UnitTestCase;
use Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use OpenAI\Factory;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the model filtering in OpenAiProvider::getModels().
 *
 * The model list comes from a mocked HTTP response, so no API call is made.
 *
 * @group ai_provider_openai
 */
#[Group('ai_provider_openai')]
class OpenAiProviderModelsTest extends UnitTestCase {

  /**
   * Model IDs from a real /v1/models response, plus older families.
   */
  protected const MODEL_IDS = [
    // Chat models.
    'gpt-4.1',
    'gpt-4.1-mini',
    'gpt-4o',
    'gpt-4o-2024-11-20',
    'gpt-4o-mini',
    'gpt-5',
    'gpt-5-mini',
    'gpt-5-nano',
    'gpt-5-search-api',
    'gpt-5.4-mini',
    'gpt-5.5-pro',
    'o3',
    'o3-pro',
    // Image generation models.
    'gpt-image-1-mini',
    'gpt-image-1.5',
    'gpt-image-2-2026-04-21',
    'dall-e-3',
    // Speech and transcription models.
    'gpt-4o-mini-tts',
    'gpt-4o-mini-tts-2025-12-15',
    'gpt-4o-transcribe',
    'gpt-4o-mini-transcribe-2025-12-15',
    'gpt-4o-mini-transcribe',
    'gpt-transcribe',
    'gpt-live-transcribe',
    'tts-1',
    'whisper-1',
    // Realtime, audio and live models.
    'gpt-realtime',
    'gpt-realtime-mini-2025-12-15',
    'gpt-realtime-translate',
    'gpt-realtime-whisper',
    'gpt-4o-realtime-preview',
    'gpt-audio',
    'gpt-audio-1.5',
    'gpt-audio-mini',
    'gpt-4o-audio-preview',
    'gpt-live-1',
    'gpt-live-1.1',
    // Other operation types.
    'text-embedding-3-small',
    'omni-moderation-latest',
  ];

  /**
   * Builds a provider whose client lists the given models.
   *
   * @param string[] $ids
   *   The model IDs the mocked /v1/models endpoint returns.
   *
   * @return \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
   *   The provider, with a mocked client and no cache.
   */
  protected function provider(array $ids): OpenAiProvider {
    $data = array_map(fn(string $id) => [
      'id' => $id,
      'object' => 'model',
      'created' => 1700000000,
      'owned_by' => 'system',
    ], $ids);
    $response = new Response(200, ['Content-Type' => 'application/json'], json_encode([
      'object' => 'list',
      'data' => $data,
    ]));
    $guzzle = new GuzzleClient(['handler' => HandlerStack::create(new MockHandler([$response]))]);
    $client = (new Factory())->withApiKey('test')->withHttpClient($guzzle)->make();

    $provider = $this->getMockBuilder(OpenAiProvider::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['loadClient'])
      ->getMock();
    $provider->method('loadClient')->willReturnCallback(fn() => NULL);

    $ref = new \ReflectionObject($provider);
    $ref->getProperty('client')->setValue($provider, $client);
    $ref->getProperty('cacheBackend')->setValue($provider, new NullBackend('ai'));
    return $provider;
  }

  /**
   * Only chat models are listed for the chat operation type.
   */
  public function testChatModelsExcludeNonChatModels(): void {
    $models = $this->provider(self::MODEL_IDS)->getModels('chat', []);

    $this->assertSame([
      'gpt-4.1',
      'gpt-4.1-mini',
      'gpt-4o',
      'gpt-4o-2024-11-20',
      'gpt-4o-mini',
      'gpt-5',
      'gpt-5-mini',
      'gpt-5-nano',
      'gpt-5-search-api',
      'gpt-5.4-mini',
      'gpt-5.5-pro',
      'o3',
      'o3-pro',
    ], array_keys($models));
  }

}
