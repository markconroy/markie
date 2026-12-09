<?php

declare(strict_types=1);

namespace Drupal\Tests\ai_provider_openai\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests which models reason, and the reasoning effort values they accept.
 *
 * @coversDefaultClass \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
 * @group ai_provider_openai
 */
#[Group('ai_provider_openai')]
#[RunTestsInSeparateProcesses]
class OpenAiReasoningEffortTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'key',
    'ai',
    'ai_provider_openai',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['ai', 'ai_provider_openai']);
  }

  /**
   * Each model offers the effort values of its longest matching prefix.
   *
   * Reasoning models, GPT-6 included, also use max_completion_tokens and get
   * no sampling parameters.
   *
   * @param string $model
   *   The model ID.
   * @param string[]|null $efforts
   *   The expected effort values, or NULL for a model that does not reason.
   * @param string|null $default
   *   The expected default effort.
   *
   * @covers ::getModelSettings
   * @covers ::isReasoningModel
   * @covers ::getReasoningEfforts
   */
  #[DataProvider('reasoningEffortProvider')]
  public function testReasoningEffortOptions(string $model, ?array $efforts, ?string $default): void {
    $configuration = $this->container->get('ai.provider')->createInstance('openai')->getAvailableConfiguration('chat', $model);
    if ($efforts === NULL) {
      $this->assertArrayNotHasKey('reasoning_effort', $configuration);
      $this->assertArrayHasKey('max_tokens', $configuration);
      $this->assertArrayHasKey('temperature', $configuration);
      return;
    }
    $this->assertSame($efforts, $configuration['reasoning_effort']['constraints']['options']);
    $this->assertSame($default, $configuration['reasoning_effort']['default']);
    $this->assertArrayHasKey('max_completion_tokens', $configuration);
    $this->assertArrayNotHasKey('max_tokens', $configuration);
    $this->assertArrayNotHasKey('temperature', $configuration);
    $this->assertArrayNotHasKey('top_p', $configuration);
  }

  /**
   * Data provider for testReasoningEffortOptions().
   */
  public static function reasoningEffortProvider(): array {
    $unlisted = ['low', 'medium', 'high'];
    $gpt5 = ['minimal', 'low', 'medium', 'high'];
    $xhigh = ['none', 'low', 'medium', 'high', 'xhigh'];
    $max = ['none', 'low', 'medium', 'high', 'xhigh', 'max'];
    $without_none = ['low', 'medium', 'high', 'xhigh', 'max'];
    return [
      'gpt-4o does not reason' => ['gpt-4o', NULL, NULL],
      'o3 keeps its values' => ['o3-mini', $gpt5, 'medium'],
      'o4 has no none, so no none default' => ['o4-mini', $gpt5, 'medium'],
      'gpt-5 keeps its values' => ['gpt-5-mini', $gpt5, 'medium'],
      'gpt-5-nano has no none' => ['gpt-5-nano', $gpt5, 'medium'],
      'gpt-5-pro only accepts high' => ['gpt-5-pro', ['high'], 'high'],
      'gpt-5.1 accepts none' => ['gpt-5.1', ['none', 'low', 'medium', 'high'], 'medium'],
      'gpt-5.2 adds xhigh' => ['gpt-5.2', $xhigh, 'medium'],
      'gpt-5.4-mini follows gpt-5.4' => ['gpt-5.4-mini', $xhigh, 'medium'],
      'gpt-5.4-pro, longer prefix' => ['gpt-5.4-pro', ['medium', 'high', 'xhigh'], 'medium'],
      'gpt-5.6 adds max, none by default' => ['gpt-5.6-sol', $max, 'none'],
      'gpt-6 reasons and accepts none' => ['gpt-6.1-terra', $max, 'medium'],
      'uppercase model ID' => ['GPT-6-Luna', $max, 'medium'],
      'gpt-6-astra, longer prefix' => ['gpt-6-astra', $without_none, 'medium'],
      'gpt-6.2 rejects none' => ['gpt-6.2-sol', $without_none, 'medium'],
      'unlisted GPT model reasons' => ['gpt-10-new', $unlisted, 'medium'],
      'unlisted o-series model reasons' => ['o5-mini', $unlisted, 'medium'],
    ];
  }

}
