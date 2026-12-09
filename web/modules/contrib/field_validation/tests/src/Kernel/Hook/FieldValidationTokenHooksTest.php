<?php

namespace Drupal\Tests\field_validation\Kernel\Hook;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the tokens of the current field.
 *
 * @see \Drupal\field_validation\Hook\FieldValidationTokenHooks
 *
 * @package Drupal\Tests\field_validation\Kernel
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class FieldValidationTokenHooksTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'field', 'field_validation'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    // The system tokens need the date formats.
    $this->installConfig(['system']);
  }

  /**
   * Tests the token info of the current field.
   */
  public function testTokenInfo(): void {
    $info = \Drupal::token()->getInfo();
    $this->assertArrayHasKey('current-field', $info['types']);
    $this->assertSame(
      ['entity-type', 'bundle', 'field-name', 'value'],
      array_keys($info['tokens']['current-field'])
    );
  }

  /**
   * Tests the replacement of the tokens of the current field.
   */
  public function testTokens(): void {
    $text = '[current-field:entity-type] [current-field:bundle] [current-field:field-name] [current-field:value]';
    $data = [
      'current_field' => [
        'entity_type' => 'node',
        'bundle' => 'article',
        'field_name' => 'field_text',
        'value' => 'foo',
      ],
    ];
    $this->assertSame('node article field_text foo', \Drupal::token()->replace($text, $data));

    // Without data for the current field, the tokens are not replaced.
    $this->assertSame($text, \Drupal::token()->replace($text));
  }

}
