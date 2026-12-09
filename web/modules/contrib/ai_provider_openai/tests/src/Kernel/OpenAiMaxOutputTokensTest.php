<?php

declare(strict_types=1);

namespace Drupal\Tests\ai_provider_openai\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the documented output limit of each chat model.
 *
 * @coversDefaultClass \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
 * @group ai_provider_openai
 */
#[Group('ai_provider_openai')]
#[RunTestsInSeparateProcesses]
class OpenAiMaxOutputTokensTest extends KernelTestBase {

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
   * Models get the limit of their longest listed prefix, or the shared 4096.
   *
   * Reasoning models use max_completion_tokens, other models max_tokens.
   *
   * @covers ::getModelSettings
   * @covers ::maxOutputTokens
   */
  public function testMaxOutputTokensPerModel(): void {
    $provider = $this->container->get('ai.provider')->createInstance('openai');
    $max = function (string $model) use ($provider): int {
      $configuration = $provider->getAvailableConfiguration('chat', $model);
      $setting = $configuration['max_completion_tokens'] ?? $configuration['max_tokens'];
      return $setting['constraints']['max'];
    };
    $this->assertSame(16384, $max('gpt-4o'));
    $this->assertSame(32768, $max('gpt-4.1-mini'));
    // The longer "o1-mini" prefix wins over "o1".
    $this->assertSame(65536, $max('o1-mini'));
    $this->assertSame(100000, $max('o4-mini'));
    // The longer "gpt-5-chat" prefix wins over "gpt-5".
    $this->assertSame(128000, $max('gpt-5-mini'));
    $this->assertSame(16384, $max('gpt-5-chat-latest'));
    $this->assertSame(16384, $max('chatgpt-4o-latest'));
    // Models that are not listed keep the shared limit.
    $this->assertSame(4096, $max('gpt-4-turbo'));
  }

}
