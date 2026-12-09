<?php

declare(strict_types=1);

namespace Drupal\Tests\ai_provider_openai\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests ai_provider_openai_update_10003().
 *
 * @group ai_provider_openai
 */
#[Group('ai_provider_openai')]
class ModerationModelUpdateTest extends KernelTestBase {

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
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->container->get('module_handler')->loadInclude('ai_provider_openai', 'install');
  }

  /**
   * A stored text-moderation-latest default is replaced.
   */
  public function testRetiredDefaultIsReplaced(): void {
    $this->config('ai.settings')->set('default_providers', [
      'chat' => ['provider_id' => 'openai', 'model_id' => 'gpt-5.2'],
      'moderation' => ['provider_id' => 'openai', 'model_id' => 'text-moderation-latest'],
    ])->save();
    $this->config('ai.external_moderation')->set('moderations', [
      [
        'provider' => 'anthropic',
        'tags' => '',
        'models' => ['openai__text-moderation-latest', 'openai__omni-moderation-latest'],
      ],
    ])->save();

    ai_provider_openai_update_10003();

    $defaults = $this->config('ai.settings')->get('default_providers');
    $this->assertSame(['provider_id' => 'openai', 'model_id' => 'omni-moderation-latest'], $defaults['moderation']);
    $this->assertSame(['provider_id' => 'openai', 'model_id' => 'gpt-5.2'], $defaults['chat']);
    $this->assertSame(['openai__omni-moderation-latest'], $this->config('ai.external_moderation')->get('moderations')[0]['models']);
  }

  /**
   * Other providers' models and current OpenAI models are left alone.
   */
  public function testOtherModelsAreKept(): void {
    $default_providers = [
      'moderation' => ['provider_id' => 'other', 'model_id' => 'text-moderation-latest'],
    ];
    $this->config('ai.settings')->set('default_providers', $default_providers)->save();
    $moderations = [
      [
        'provider' => 'anthropic',
        'tags' => '',
        'models' => ['openai__omni-moderation-2024-09-26', 'other__text-moderation-latest'],
      ],
    ];
    $this->config('ai.external_moderation')->set('moderations', $moderations)->save();

    ai_provider_openai_update_10003();

    $this->assertSame($default_providers, $this->config('ai.settings')->get('default_providers'));
    $this->assertSame($moderations, $this->config('ai.external_moderation')->get('moderations'));
  }

}
