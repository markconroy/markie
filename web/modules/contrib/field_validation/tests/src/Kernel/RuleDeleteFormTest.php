<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Kernel;

use Drupal\field_validation\Form\FieldValidationRuleDeleteForm;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Tests the rule delete form.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class RuleDeleteFormTest extends FieldValidationKernelTestBase {

  /**
   * Tests the delete form for a rule that does not exist.
   */
  public function testMissingRule(): void {
    $this->createTestField('string');
    $rule_set = $this->addRule('not_blank_constraint_rule', []);
    $this->expectException(NotFoundHttpException::class);
    $this->container->get('form_builder')->getForm(FieldValidationRuleDeleteForm::class, $rule_set, 'no-such-rule');
  }

}
