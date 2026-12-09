<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Kernel;

use Drupal\entity_test\Entity\EntityTest;
use Drupal\field_validation\Plugin\FieldValidationRule\NotBlankConstraintFieldValidationRule;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests conditions on rules that are built without create().
 *
 * Modules such as ai_validations override create() and call the constructor
 * themselves, so the base class create() never runs.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class RuleConditionWithoutCreateTest extends FieldValidationKernelTestBase {

  /**
   * Tests checkCondition() on a rule built with the constructor.
   */
  public function testConditionWithoutCreate(): void {
    $this->createTestField('string');
    $plugin_id = 'not_blank_constraint_rule';
    $definition = $this->container->get('plugin.manager.field_validation.field_validation_rule')->getDefinition($plugin_id);
    $rule = new NotBlankConstraintFieldValidationRule(
      [],
      $plugin_id,
      $definition,
      $this->container->get('logger.factory')->get('field_validation'),
      $this->container->get('token'),
    );
    $rule->setCondition([
      'field' => self::FIELD_NAME,
      'operator' => 'equals',
      'value' => 'yes',
    ]);

    $this->assertTrue($rule->checkCondition(EntityTest::create([self::FIELD_NAME => 'yes'])));
    $this->assertFalse($rule->checkCondition(EntityTest::create([self::FIELD_NAME => 'no'])));
  }

}
