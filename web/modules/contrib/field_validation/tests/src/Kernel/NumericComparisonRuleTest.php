<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Kernel;

use Drupal\entity_test\Entity\EntityTest;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\field_validation\Entity\FieldValidationRuleSet;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests comparison rules against a number field.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class NumericComparisonRuleTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['entity_test', 'field', 'field_validation', 'system', 'user'];

  /**
   * Rules, field type, a valid value, an invalid value and the message.
   *
   * @return array<string, array{string, string, int|float, int|float, string}>
   *   The test cases.
   */
  public static function ruleProvider(): array {
    return [
      'identical_to integer' => [
        'identical_to_constraint_rule',
        'integer',
        10,
        11,
        'This value should be identical to int 10.',
      ],
      'not_identical_to integer' => [
        'not_identical_to_constraint_rule',
        'integer',
        11,
        10,
        'This value should not be identical to int 10.',
      ],
      'identical_to float' => [
        'identical_to_constraint_rule',
        'float',
        10.0,
        10.5,
        'This value should be identical to float 10.',
      ],
      'greater_than integer' => [
        'greater_than_constraint_rule',
        'integer',
        11,
        10,
        'This value should be greater than 10.',
      ],
    ];
  }

  /**
   * Tests a rule in both validate modes.
   *
   * @dataProvider ruleProvider
   */
  #[DataProvider('ruleProvider')]
  public function testNumericComparison(string $rule_id, string $field_type, int|float $valid, int|float $invalid, string $message): void {
    $this->installEntitySchema('entity_test');
    $this->installEntitySchema('user');
    FieldStorageConfig::create([
      'field_name' => 'field_number',
      'entity_type' => 'entity_test',
      'type' => $field_type,
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_number',
      'entity_type' => 'entity_test',
      'bundle' => 'entity_test',
    ])->save();

    foreach (['default', 'direct'] as $validate_mode) {
      $rule_set = FieldValidationRuleSet::load('entity_test_entity_test');
      $rule_set?->delete();
      $rule_set = FieldValidationRuleSet::create([
        'name' => 'entity_test_entity_test',
        'label' => 'Entity test',
        'entity_type' => 'entity_test',
        'bundle' => 'entity_test',
      ]);
      $rule_set->addFieldValidationRule([
        'id' => $rule_id,
        'title' => 'Compare',
        'weight' => 1,
        'field_name' => 'field_number',
        'column' => 'value',
        'error_message' => '',
        'roles' => [],
        'data' => [
          'validate_mode' => $validate_mode,
          'value' => '10',
        ],
      ]);
      $rule_set->save();
      $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();

      $this->assertSame([], $this->getMessages($valid), $validate_mode);
      $this->assertSame([$message], $this->getMessages($invalid), $validate_mode);
    }
  }

  /**
   * Validates an entity with the given number and returns the messages.
   *
   * @param int|float $number
   *   The field_number value.
   *
   * @return string[]
   *   The plain text violation messages on field_number.
   */
  protected function getMessages(int|float $number): array {
    $entity = EntityTest::create(['name' => 'test', 'field_number' => $number]);
    $messages = [];
    foreach ($entity->validate()->getByField('field_number') as $violation) {
      $messages[] = strip_tags((string) $violation->getMessage());
    }
    return $messages;
  }

}
