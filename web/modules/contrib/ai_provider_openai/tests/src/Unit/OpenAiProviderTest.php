<?php

declare(strict_types=1);

namespace Drupal\Tests\ai_provider_openai\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Drupal\ai\OperationType\Chat\ChatInput;
use Drupal\ai\OperationType\Chat\ChatMessage;
use Drupal\ai\OperationType\Chat\Tools\ToolsFunctionInput;
use Drupal\ai\OperationType\Chat\Tools\ToolsInput;
use Drupal\ai\OperationType\Chat\Tools\ToolsPropertyInput;
use Drupal\Tests\UnitTestCase;
use Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use OpenAI\Factory;

/**
 * Unit tests for OpenAI moderation handling.
 *
 * Uses a real OpenAI client backed by a mocked Guzzle handler so the SDK's
 * request/response handling is exercised without network access.
 *
 * @coversDefaultClass \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
 * @group ai_provider_openai
 */
#[Group('ai_provider_openai')]
class OpenAiProviderTest extends UnitTestCase {

  /**
   * The HTTP requests sent by the provider's client.
   *
   * @var array
   */
  protected array $requests = [];

  /**
   * Build an OpenAiProvider whose client returns the queued HTTP responses.
   *
   * @param \GuzzleHttp\Psr7\Response[] $responses
   *   Canned HTTP responses, consumed in order.
   * @param bool|null $moderation
   *   The moderation flag to set on the provider.
   * @param array $ai_settings
   *   The ai.settings configuration values.
   *
   * @return \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
   *   The provider with a mocked client and stubbed loadClient().
   */
  protected function provider(array $responses, ?bool $moderation = NULL, array $ai_settings = []): OpenAiProvider {
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($this->requests));
    $guzzle = new GuzzleClient(['handler' => $stack]);
    $client = (new Factory())->withApiKey('test')->withHttpClient($guzzle)->make();

    $provider = $this->getMockBuilder(OpenAiProvider::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['loadClient'])
      ->getMock();
    // loadClient() is a no-op so the injected client is preserved.
    $provider->method('loadClient')->willReturnCallback(fn() => NULL);

    $ref = new \ReflectionObject($provider);
    $clientProp = $ref->getProperty('client');
    $clientProp->setValue($provider, $client);
    if ($moderation !== NULL) {
      $modProp = $ref->getProperty('moderation');
      $modProp->setValue($provider, $moderation);
    }
    $ref->getProperty('pluginId')->setValue($provider, 'openai');
    $ref->getProperty('configFactory')->setValue($provider, $this->getConfigFactoryStub(['ai.settings' => $ai_settings]));
    return $provider;
  }

  /**
   * Build a moderation HTTP response from a list of flagged booleans.
   */
  protected function moderationResponse(array $flaggedList): Response {
    $results = array_map(fn(bool $flagged) => [
      'flagged' => $flagged,
      'categories' => [],
      'category_scores' => [],
    ], $flaggedList);
    return new Response(200, ['Content-Type' => 'application/json'], json_encode([
      'id' => 'test-id',
      'model' => 'omni-moderation-latest',
      'results' => $results,
    ]));
  }

  /**
   * Moderation information holds the category flags, not the scores.
   *
   * @covers ::moderation
   */
  public function testModerationInformationUsesCategoryFlags(): void {
    $categories = ['harassment' => FALSE, 'violence' => TRUE];
    $provider = $this->provider([
      new Response(200, ['Content-Type' => 'application/json'], json_encode([
        'id' => 'test-id',
        'model' => 'omni-moderation-latest',
        'results' => [
          [
            'flagged' => TRUE,
            'categories' => $categories,
            'category_scores' => ['harassment' => 0.0012, 'violence' => 0.91],
          ],
        ],
      ])),
    ]);

    $normalized = $provider->moderation('text', 'omni-moderation-latest')->getNormalized();
    $this->assertSame($categories, $normalized->getInformation());
  }

  /**
   * The moderation run uses the default moderation model of OpenAI.
   *
   * @covers ::moderationEndpoints
   */
  #[DataProvider('moderationModelProvider')]
  public function testModerationEndpointsModel(array $ai_settings, string $expected_model): void {
    $provider = $this->provider([$this->moderationResponse([FALSE])], TRUE, $ai_settings);

    $provider->moderationEndpoints('text');

    $payload = json_decode((string) $this->requests[0]['request']->getBody(), TRUE);
    $this->assertSame($expected_model, $payload['model']);
  }

  /**
   * Data provider for testModerationEndpointsModel().
   */
  public static function moderationModelProvider(): array {
    return [
      'no default moderation provider' => [
        [],
        'omni-moderation-latest',
      ],
      'OpenAI is the default moderation provider' => [
        [
          'default_providers' => [
            'moderation' => ['provider_id' => 'openai', 'model_id' => 'text-moderation-stable'],
          ],
        ],
        'text-moderation-stable',
      ],
      'another provider is the default moderation provider' => [
        [
          'default_providers' => [
            'moderation' => ['provider_id' => 'mistral', 'model_id' => 'mistral-moderation-latest'],
          ],
        ],
        'omni-moderation-latest',
      ],
    ];
  }

  /**
   * With tools, only models that accept "none" get reasoning turned off.
   *
   * See https://www.drupal.org/i/3622183: gpt-5-nano refuses "none".
   *
   * @covers ::chat
   */
  #[DataProvider('toolReasoningEffortProvider')]
  public function testToolCallReasoningEffort(string $model, string $effort, string $expected): void {
    $provider = $this->provider([
      new Response(200, ['Content-Type' => 'application/json'], json_encode([
        'id' => 'chatcmpl-test',
        'object' => 'chat.completion',
        'created' => 1,
        'model' => $model,
        'choices' => [
          [
            'index' => 0,
            'message' => ['role' => 'assistant', 'content' => 'ok'],
            'finish_reason' => 'stop',
          ],
        ],
        'usage' => ['prompt_tokens' => 1, 'completion_tokens' => 1, 'total_tokens' => 2],
      ])),
    ], FALSE);
    $provider->setConfiguration(['reasoning_effort' => $effort]);
    $property = new ToolsPropertyInput('message');
    $property->setType('string');
    $function = new ToolsFunctionInput('show_message');
    $function->setDescription('Shows a message.');
    $function->setProperties([$property]);
    $input = new ChatInput([new ChatMessage('user', 'Hi')]);
    $input->setChatTools(new ToolsInput([$function]));

    $provider->chat($input, $model);

    $payload = json_decode((string) $this->requests[0]['request']->getBody(), TRUE);
    $this->assertSame($expected, $payload['reasoning_effort']);
    $this->assertNotEmpty($payload['tools']);
  }

  /**
   * Data provider for testToolCallReasoningEffort().
   */
  public static function toolReasoningEffortProvider(): array {
    return [
      'gpt-5-nano keeps its effort' => ['gpt-5-nano', 'minimal', 'minimal'],
      'o3 keeps its effort' => ['o3', 'low', 'low'],
      'gpt-5.4 turns reasoning off' => ['gpt-5.4', 'medium', 'none'],
      'gpt-5.6 turns reasoning off' => ['gpt-5.6-sol', 'high', 'none'],
    ];
  }

}
