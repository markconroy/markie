<?php

namespace Drupal\Tests\ai_provider_openai\Kernel;

use Drupal\Core\Http\ClientFactory;
use Drupal\KernelTests\KernelTestBase;
use Drupal\ai_provider_openai\Form\OpenAiConfigForm;
use Drupal\ai_provider_openai\OpenAiHelper;
use Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that setup only sets default models the API key can list.
 *
 * The model list comes from a mock HTTP transport, so no network is used.
 *
 * @group ai_provider_openai
 *
 * @coversDefaultClass \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
 */
#[Group('ai_provider_openai')]
#[RunTestsInSeparateProcesses]
class OpenAiSetupDefaultsTest extends KernelTestBase {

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
   * The models a key without a verified organization lists, in part.
   */
  protected const UNVERIFIED_KEY_MODELS = [
    'gpt-5.2',
    'gpt-image-1-mini',
    'text-embedding-3-small',
    'omni-moderation-latest',
    'tts-1-hd',
    'whisper-1',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['ai', 'ai_provider_openai']);
  }

  /**
   * Creates an OpenAI provider whose transport returns the given responses.
   *
   * @param \GuzzleHttp\Psr7\Response[] $responses
   *   The canned HTTP responses, used in order.
   *
   * @return \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
   *   The provider.
   */
  protected function provider(array $responses): OpenAiProvider {
    $provider = $this->container->get('ai.provider')->createInstance('openai')->getPlugin();
    $guzzle = new GuzzleClient(['handler' => HandlerStack::create(new MockHandler($responses))]);
    $this->setProtected($provider, 'httpClient', $guzzle);
    $this->setProtected($provider, 'apiKey', 'test-key');
    return $provider;
  }

  /**
   * Builds a model list response.
   *
   * @param string[] $ids
   *   The model IDs to list.
   *
   * @return \GuzzleHttp\Psr7\Response
   *   The response.
   */
  protected function modelsResponse(array $ids): Response {
    return new Response(200, ['Content-Type' => 'application/json'], json_encode([
      'object' => 'list',
      'data' => array_map(fn(string $id) => [
        'id' => $id,
        'object' => 'model',
        'created' => 1700000000,
        'owned_by' => 'system',
      ], $ids),
    ]));
  }

  /**
   * Sets a protected property on an object.
   */
  protected function setProtected(object $object, string $property, mixed $value): void {
    $reflection = new \ReflectionProperty($object, $property);
    $reflection->setValue($object, $value);
  }

  /**
   * Saves a test API key and sets it in the provider settings.
   */
  protected function saveKey(): void {
    $this->container->get('entity_type.manager')->getStorage('key')->create([
      'id' => 'openai_test',
      'label' => 'OpenAI test',
      'key_type' => 'authentication',
      'key_provider' => 'config',
      'key_provider_settings' => ['key_value' => 'test-key'],
    ])->save();
    $this->config('ai_provider_openai.settings')->set('api_key', 'openai_test')->save();
  }

  /**
   * Setup picks the first image model the key can list.
   *
   * @covers ::getSetupData
   */
  public function testSetupDataSkipsModelsTheKeyCannotList(): void {
    $setup = $this->provider([$this->modelsResponse(static::UNVERIFIED_KEY_MODELS)])->getSetupData();

    $this->assertSame('gpt-image-1-mini', $setup['default_models']['text_to_image']);
    // 1.2.x has no image to image operation.
    $this->assertArrayNotHasKey('image_to_image', $setup['default_models']);
    $this->assertSame('gpt-5.2', $setup['default_models']['chat']);
    $this->assertSame('tts-1-hd', $setup['default_models']['text_to_speech']);
    $this->assertSame([], $setup['unavailable_default_models']);
  }

  /**
   * The preferred image model is used when the key can list it.
   *
   * @covers ::getSetupData
   */
  public function testSetupDataPrefersFirstCandidate(): void {
    $models = array_merge(static::UNVERIFIED_KEY_MODELS, ['gpt-image-1', 'gpt-image-1.5']);
    $setup = $this->provider([$this->modelsResponse($models)])->getSetupData();

    // On 1.2.x the first candidate is gpt-image-1, the earlier default.
    $this->assertSame('gpt-image-1', $setup['default_models']['text_to_image']);
  }

  /**
   * An operation type is left out when the key can list none of its models.
   *
   * @covers ::getSetupData
   */
  public function testSetupDataLeavesOutUnavailableOperationTypes(): void {
    $setup = $this->provider([$this->modelsResponse(['gpt-4.1', 'whisper-1'])])->getSetupData();

    $this->assertSame('gpt-4.1', $setup['default_models']['chat']);
    $this->assertArrayNotHasKey('text_to_image', $setup['default_models']);
    $this->assertArrayNotHasKey('embeddings', $setup['default_models']);
    $this->assertSame(['gpt-image-1', 'gpt-image-1.5', 'gpt-image-1-mini'], $setup['unavailable_default_models']['text_to_image']);
    $this->assertArrayNotHasKey('speech_to_text', $setup['unavailable_default_models']);
  }

  /**
   * Without a model list, setup falls back to the first candidates.
   *
   * @covers ::getSetupData
   */
  public function testSetupDataFallsBackWhenModelsCannotBeListed(): void {
    $error = new Response(401, ['Content-Type' => 'application/json'], json_encode([
      'error' => [
        'message' => 'Incorrect API key provided.',
        'type' => 'invalid_request_error',
        'param' => NULL,
        'code' => 'invalid_api_key',
      ],
    ]));
    $setup = $this->provider([$error])->getSetupData();

    $this->assertSame('gpt-image-1', $setup['default_models']['text_to_image']);
    $this->assertSame('gpt-5.4', $setup['default_models']['chat']);
    $this->assertSame([], $setup['unavailable_default_models']);

    // No saved key: no request is sent (the empty mock queue would throw).
    $provider = $this->provider([]);
    $this->setProtected($provider, 'apiKey', '');
    $this->assertSame('gpt-image-1', $provider->getSetupData()['default_models']['text_to_image']);
  }

  /**
   * After a recipe setup, defaults the key cannot list are replaced.
   *
   * @covers ::postSetup
   */
  public function testPostSetupReplacesUnavailableDefaults(): void {
    $this->config('ai.settings')->set('default_providers', [
      // Set by setup before the key was saved: not listed, so replaced.
      'text_to_image' => ['provider_id' => 'openai', 'model_id' => 'gpt-image-1'],
      // Not listed and no candidate is listed: removed.
      'embeddings' => ['provider_id' => 'openai', 'model_id' => 'text-embedding-3-small'],
      // Listed: kept.
      'chat' => ['provider_id' => 'openai', 'model_id' => 'gpt-5.2'],
      // Chosen by hand, not a candidate: kept.
      'image_to_image' => ['provider_id' => 'openai', 'model_id' => 'dall-e-2'],
      // Another provider: kept.
      'text_to_speech' => ['provider_id' => 'other', 'model_id' => 'tts-1-hd'],
    ])->save();

    $provider = $this->provider([$this->modelsResponse(['gpt-5.2', 'gpt-image-1-mini', 'whisper-1'])]);
    $helper = $this->createMock(OpenAiHelper::class);
    $helper->expects($this->once())->method('testRateLimit');
    $this->setProtected($provider, 'openAiHelper', $helper);
    // postSetup() loads the saved key for the rate limit check.
    $this->saveKey();

    $provider->postSetup();

    // Config sorts the keys, so compare without order.
    $this->assertEquals([
      'text_to_image' => ['provider_id' => 'openai', 'model_id' => 'gpt-image-1-mini'],
      'chat' => ['provider_id' => 'openai', 'model_id' => 'gpt-5.2'],
      'image_to_image' => ['provider_id' => 'openai', 'model_id' => 'dall-e-2'],
      'text_to_speech' => ['provider_id' => 'other', 'model_id' => 'tts-1-hd'],
    ], $this->config('ai.settings')->get('default_providers'));
  }

  /**
   * The settings form sets only listed models, and warns about the rest.
   *
   * @covers \Drupal\ai_provider_openai\Form\OpenAiConfigForm::submitForm
   */
  public function testConfigFormWarnsWhenNoDefaultCanBeSet(): void {
    $this->saveKey();
    $this->config('ai.settings')->set('default_providers', [])->save();
    // The provider the form creates gets its HTTP client from this factory.
    $models = $this->modelsResponse(['gpt-5.2', 'whisper-1', 'text-embedding-3-small']);
    $guzzle = new GuzzleClient(['handler' => HandlerStack::create(new MockHandler([$models]))]);
    $factory = $this->createMock(ClientFactory::class);
    $factory->method('fromOptions')->willReturn($guzzle);
    $this->container->set('http_client_factory', $factory);

    // Run the step of submitForm() that sets the defaults; the rest of it
    // checks the rate limit with a real request.
    $form = $this->container->get('class_resolver')->getInstanceFromDefinition(OpenAiConfigForm::class);
    (new \ReflectionMethod($form, 'setDefaultModels'))->invoke($form);

    $defaults = $this->config('ai.settings')->get('default_providers');
    $this->assertSame('gpt-5.2', $defaults['chat']['model_id']);
    $this->assertSame('whisper-1', $defaults['speech_to_text']['model_id']);
    $this->assertArrayNotHasKey('text_to_image', $defaults);
    $this->assertArrayNotHasKey('text_to_speech', $defaults);

    $warnings = array_map('strval', $this->container->get('messenger')->messagesByType('warning'));
    // text_to_image, moderation and text_to_speech.
    $this->assertCount(3, $warnings);
    $this->assertStringContainsString('No default model was set for <em class="placeholder">text_to_image</em>', $warnings[0]);
    $this->assertStringContainsString('gpt-image-1, gpt-image-1.5, gpt-image-1-mini', $warnings[0]);
  }

}
