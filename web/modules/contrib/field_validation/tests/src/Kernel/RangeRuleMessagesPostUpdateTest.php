<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Kernel;

use Drupal\field_validation\Entity\FieldValidationRuleSet;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests field_validation_post_update_range_rule_messages().
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class RangeRuleMessagesPostUpdateTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['field', 'field_validation', 'system', 'user'];

  /**
   * Tests that only the swapped default messages are corrected.
   */
  public function testPostUpdate(): void {
    $rule_set = FieldValidationRuleSet::create([
      'name' => 'node_article',
      'label' => 'Article',
      'entity_type' => 'node',
      'bundle' => 'article',
    ]);
    $swapped = $rule_set->addFieldValidationRule($this->rangeRule('This value should be %limit or less.', 'This value should be %limit or more.'));
    $custom = $rule_set->addFieldValidationRule($this->rangeRule('Too small.', 'Too big.'));
    $rule_set->save();

    $this->container->get('module_handler')->loadInclude('field_validation', 'php', 'field_validation.post_update');
    $sandbox = [];
    field_validation_post_update_range_rule_messages($sandbox);

    $rules = FieldValidationRuleSet::load('node_article')->get('field_validation_rules');
    $this->assertSame('This value should be %limit or more.', $rules[$swapped]['data']['minMessage']);
    $this->assertSame('This value should be %limit or less.', $rules[$swapped]['data']['maxMessage']);
    $this->assertSame('Too small.', $rules[$custom]['data']['minMessage']);
    $this->assertSame('Too big.', $rules[$custom]['data']['maxMessage']);
  }

  /**
   * Returns a Range rule configuration with the given messages.
   *
   * @param string $min_message
   *   The min message.
   * @param string $max_message
   *   The max message.
   *
   * @return array
   *   The rule configuration.
   */
  protected function rangeRule(string $min_message, string $max_message): array {
    return [
      'id' => 'range_constraint_rule',
      'title' => 'Range',
      'weight' => 1,
      'field_name' => 'field_number',
      'column' => 'value',
      'error_message' => '',
      'roles' => [],
      'data' => [
        'validate_mode' => 'default',
        'min' => '1',
        'max' => '',
        'minMessage' => $min_message,
        'maxMessage' => $max_message,
      ],
    ];
  }

}
