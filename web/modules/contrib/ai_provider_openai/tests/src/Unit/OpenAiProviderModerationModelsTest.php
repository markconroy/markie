<?php

declare(strict_types=1);

namespace Drupal\Tests\ai_provider_openai\Unit;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Tests\UnitTestCase;
use Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use OpenAI\Factory;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the moderation model list built by getModels().
 *
 * @coversDefaultClass \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
 * @group ai_provider_openai
 */
#[Group('ai_provider_openai')]
class OpenAiProviderModerationModelsTest extends UnitTestCase {

  /**
   * Builds a provider whose models endpoint returns the given model ids.
   *
   * @param string[] $model_ids
   *   The model ids the mocked /v1/models endpoint lists.
   *
   * @return \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
   *   The provider with a mocked client and an empty cache.
   */
  protected function providerListing(array $model_ids): OpenAiProvider {
    $data = array_map(fn(string $id) => [
      'id' => $id,
      'object' => 'model',
      'created' => 1700000000,
      'owned_by' => 'system',
    ], $model_ids);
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

    $cache = $this->createMock(CacheBackendInterface::class);
    $cache->method('get')->willReturn(FALSE);

    $ref = new \ReflectionObject($provider);
    $ref->getProperty('client')->setValue($provider, $client);
    $ref->getProperty('cacheBackend')->setValue($provider, $cache);
    return $provider;
  }

  /**
   * The retired text-moderation-latest model is not added to the list.
   */
  public function testRetiredModerationModelNotOffered(): void {
    $provider = $this->providerListing([
      'gpt-5.2',
      'omni-moderation-2024-09-26',
      'omni-moderation-latest',
      'text-embedding-3-small',
    ]);

    $this->assertSame([
      'omni-moderation-2024-09-26' => 'omni-moderation-2024-09-26',
      'omni-moderation-latest' => 'omni-moderation-latest',
    ], $provider->getModels('moderation', []));
  }

  /**
   * The default moderation model is offered even when the API omits it.
   */
  public function testDefaultModerationModelAlwaysOffered(): void {
    $provider = $this->providerListing(['gpt-5.2']);

    $this->assertSame([
      'omni-moderation-latest' => 'omni-moderation-latest',
    ], $provider->getModels('moderation', []));
  }

}
