<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Kernel;

use Drupal\entity_test\Entity\EntityTest;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\field_validation\Entity\FieldValidationRuleSet;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Tests that rule set changes apply without a manual cache clear.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class RuleSetFieldDefinitionCacheTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['entity_test', 'field', 'field_validation', 'system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('entity_test');
    $this->installEntitySchema('user');
    FieldStorageConfig::create([
      'field_name' => 'field_text',
      'entity_type' => 'entity_test',
      'type' => 'string',
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_text',
      'entity_type' => 'entity_test',
      'bundle' => 'entity_test',
    ])->save();
  }

  /**
   * Tests adding and removing a rule from code.
   *
   * @testWith ["default"]
   *           ["direct"]
   */
  #[TestWith(['default'])]
  #[TestWith(['direct'])]
  public function testRuleSetChanges(string $validate_mode): void {
    // Validating once caches the field definitions without the rule.
    $this->assertSame([], $this->getMessages('ab'));

    $rule_set = FieldValidationRuleSet::create([
      'name' => 'entity_test_entity_test',
      'label' => 'Entity test',
      'entity_type' => 'entity_test',
      'bundle' => 'entity_test',
    ]);
    $rule = [
      'id' => 'length_constraint_rule',
      'title' => 'Length',
      'weight' => 1,
      'field_name' => 'field_text',
      'column' => 'value',
      'error_message' => '',
      'roles' => [],
      'data' => [
        'validate_mode' => $validate_mode,
        'min' => 3,
        'minMessage' => 'Too short.',
      ],
    ];
    $uuid = $rule_set->addFieldValidationRule($rule);
    $rule_set->save();
    $this->assertSame(['Too short.'], $this->getMessages('ab'));

    $rule_set->deleteFieldValidationRule($rule_set->getFieldValidationRule($uuid));
    $this->assertSame([], $this->getMessages('ab'));

    $rule_set->addFieldValidationRule($rule);
    $rule_set->save();
    $this->assertSame(['Too short.'], $this->getMessages('ab'));
    $rule_set->delete();
    $this->assertSame([], $this->getMessages('ab'));
  }

  /**
   * Validates an entity with the given text and returns the field messages.
   *
   * @param string $text
   *   The field_text value.
   *
   * @return string[]
   *   The violation messages on field_text.
   */
  protected function getMessages(string $text): array {
    $entity = EntityTest::create(['name' => 'test', 'field_text' => $text]);
    $messages = [];
    foreach ($entity->validate()->getByField('field_text') as $violation) {
      $messages[] = strip_tags((string) $violation->getMessage());
    }
    return $messages;
  }

}
