<?php

declare(strict_types=1);

namespace Drupal\Tests\ai_provider_openai\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Yaml\Yaml;

/**
 * Tests the image settings the OpenAI provider offers per model.
 *
 * @coversDefaultClass \Drupal\ai_provider_openai\Plugin\AiProvider\OpenAiProvider
 * @group ai_provider_openai
 */
#[Group('ai_provider_openai')]
class OpenAiProviderImageSettingsTest extends UnitTestCase {

  /**
   * Gets the settings for a model, as getAvailableConfiguration() builds them.
   *
   * @param string $operation_type
   *   The operation type.
   * @param string $model_id
   *   The model ID.
   *
   * @return array
   *   The model settings.
   */
  protected function settings(string $operation_type, string $model_id): array {
    $definition = Yaml::parseFile(dirname(__DIR__, 3) . '/definitions/api_defaults.yml');
    $provider = (new \ReflectionClass(OpenAiProvider::class))->newInstanceWithoutConstructor();
    return $provider->getModelSettings($model_id, $definition[$operation_type]['configuration']);
  }

  /**
   * Provides the image models and the sizes OpenAI accepts for them.
   *
   * @return array
   *   The operation type, the model ID and the expected sizes.
   */
  public static function imageSizesProvider(): array {
    $gpt_image_1 = ['1024x1024', '1024x1536', '1536x1024', 'auto'];
    $gpt_image_2 = ['1024x1024', '1024x1536', '1536x1024', '1024x1792', '1792x1024', 'auto'];
    return [
      'gpt-image-1 text to image' => ['text_to_image', 'gpt-image-1', $gpt_image_1],
      'gpt-image-1-mini text to image' => ['text_to_image', 'gpt-image-1-mini', $gpt_image_1],
      'gpt-image-1.5 text to image' => ['text_to_image', 'gpt-image-1.5', $gpt_image_1],
      'gpt-image-2 text to image' => ['text_to_image', 'gpt-image-2', $gpt_image_2],
      'dall-e-3 text to image' => ['text_to_image', 'dall-e-3', ['1024x1024', '1024x1792', '1792x1024']],
      'dall-e-2 text to image' => ['text_to_image', 'dall-e-2', ['256x256', '512x512', '1024x1024']],
    ];
  }

  /**
   * Tests that each image model is only offered the sizes it accepts.
   *
   * @param string $operation_type
   *   The operation type.
   * @param string $model_id
   *   The model ID.
   * @param string[] $expected
   *   The sizes OpenAI accepts for the model.
   */
  #[DataProvider('imageSizesProvider')]
  public function testImageSizes(string $operation_type, string $model_id, array $expected): void {
    $size = $this->settings($operation_type, $model_id)['size'];
    $this->assertSame($expected, $size['constraints']['options']);
    $this->assertContains($size['default'], $expected);
    // The label and type come from api_defaults.yml.
    $this->assertSame('Size', $size['label']);
  }

  /**
   * Tests that the default sizes are accepted by every image model.
   *
   * Models without their own sizes, such as a new image model, fall back to
   * the sizes in api_defaults.yml.
   */
  public function testDefaultSizesAreAcceptedByEveryModel(): void {
    $accepted_by_all = ['1024x1024', '1024x1536', '1536x1024'];
    // 1.2.x has no image to image operation.
    foreach (['text_to_image'] as $operation_type) {
      $size = $this->settings($operation_type, 'some-new-image-model')['size'];
      $this->assertSame([], array_diff($size['constraints']['options'], $accepted_by_all), $operation_type);
      $this->assertContains($size['default'], $size['constraints']['options'], $operation_type);
    }
  }

  /**
   * Tests the other GPT Image settings.
   */
  public function testGptImageOtherSettings(): void {
    $settings = $this->settings('text_to_image', 'gpt-image-1-mini');
    $this->assertSame(['auto', 'low', 'medium', 'high'], $settings['quality']['constraints']['options']);
    $this->assertSame(['png', 'jpeg', 'webp'], $settings['output_format']['constraints']['options']);
    $this->assertArrayNotHasKey('response_format', $settings);
    $this->assertArrayNotHasKey('style', $settings);
  }

}
