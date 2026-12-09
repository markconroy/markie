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
 * Tests a Callback rule whose callable does not exist.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class MissingCallbackRuleTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['entity_test', 'field', 'field_validation', 'system', 'user'];

  /**
   * Tests that validation fails cleanly instead of throwing.
   *
   * @testWith ["default"]
   *           ["direct"]
   */
  #[TestWith(['default'])]
  #[TestWith(['direct'])]
  public function testMissingCallback(string $validate_mode): void {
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

    $rule_set = FieldValidationRuleSet::create([
      'name' => 'entity_test_entity_test',
      'label' => 'Entity test',
      'entity_type' => 'entity_test',
      'bundle' => 'entity_test',
    ]);
    $rule_set->addFieldValidationRule([
      'id' => 'callback_constraint_rule',
      'title' => 'Callback',
      'weight' => 1,
      'field_name' => 'field_text',
      'column' => 'value',
      'error_message' => '',
      'roles' => [],
      'data' => [
        'validate_mode' => $validate_mode,
        'value' => '\Drupal\field_validation_nonexistent\Foo::bar',
      ],
    ]);
    $rule_set->save();
    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();

    $entity = EntityTest::create(['name' => 'test', 'field_text' => 'value']);
    $messages = [];
    foreach ($entity->validate()->getByField('field_text') as $violation) {
      $messages[] = (string) $violation->getMessage();
    }
    $this->assertSame(['This value could not be validated.'], $messages);
  }

}
