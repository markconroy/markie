<?php

namespace Drupal\Tests\field_validation\Kernel\Plugin\FieldValidationRule;

use Drupal\Component\Utility\Html;
use Drupal\Tests\field_validation_legacy\Kernel\Plugin\FieldValidationRule\FieldValidationRuleBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the comparison constraint rules.
 *
 * The constraint classes of these rules have their own constructor. Drupal 12
 * passes the options to it as named arguments, earlier versions pass an array.
 *
 * @package Drupal\Tests\field_validation\Kernel
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class ComparisonConstraintFieldValidationRuleTest extends FieldValidationRuleBase {

  /**
   * Field name.
   */
  const FIELD_NAME = 'field_comparison_text';

  /**
   * The rules under test.
   *
   * Each rule compares against the value 5. The items are the rule ID, a value
   * that passes, a value that fails, and the default message for the value
   * that fails. The "identical_to_constraint_rule" rule is not in the list,
   * because Drupal core replaces its constraint class with the Symfony class.
   */
  const RULES = [
    ['divisible_by_constraint_rule', '10', '7', 'This value should be a multiple of "5".'],
    ['equal_to_constraint_rule', '5', '6', 'This value should be equal to "5".'],
    ['greater_than_constraint_rule', '6', '5', 'This value should be greater than "5".'],
    ['greater_than_or_equal_constraint_rule', '5', '4', 'This value should be greater than or equal to "5".'],
    ['less_than_constraint_rule', '4', '5', 'This value should be less than "5".'],
    ['less_than_or_equal_constraint_rule', '5', '6', 'This value should be less than or equal to "5".'],
    ['not_equal_to_constraint_rule', '6', '5', 'This value should not be equal to "5".'],
    ['not_identical_to_constraint_rule', '6', '5', 'This value should not be identical to string "5".'],
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->setupTestArticle(self::FIELD_NAME);
  }

  /**
   * Tests the rules in the "Default" validate mode.
   */
  public function testDefaultMode(): void {
    foreach (self::RULES as [$rule_id, $pass, $fail, $message]) {
      $this->setRule($rule_id, ['value' => '5']);
      $this->assertSame([], $this->validateValue($pass), $rule_id);
      $this->assertSame([$message], $this->validateValue($fail), $rule_id);

      $this->setRule($rule_id, [
        'value' => '5',
        'message' => 'Compared with %compared_value.',
      ]);
      $this->assertSame(['Compared with "5".'], $this->validateValue($fail), $rule_id);
    }
  }

  /**
   * Tests the rules in the "Direct" validate mode.
   */
  public function testDirectMode(): void {
    foreach (self::RULES as [$rule_id, $pass, $fail, $message]) {
      $this->setRule($rule_id, ['value' => '5', 'validate_mode' => 'direct']);
      $this->assertSame([], $this->validateValue($pass), $rule_id);
      $this->assertSame([$message], $this->validateValue($fail), $rule_id);

      $this->setRule($rule_id, [
        'value' => '5',
        'message' => 'Compared with %compared_value.',
        'validate_mode' => 'direct',
      ]);
      $this->assertSame(['Compared with "5".'], $this->validateValue($fail), $rule_id);
    }
  }

  /**
   * Tests the Cidr rule, whose constraint has an extra message option.
   *
   * The netmask is out of range for an IPv6 value only: Symfony 6.4 reports an
   * IPv4 netmask above 32 as an invalid CIDR notation.
   */
  public function testCidr(): void {
    foreach (['default', 'direct'] as $validate_mode) {
      $this->setRule('cidr_constraint_rule', [
        'version' => '4',
        'validate_mode' => $validate_mode,
      ]);
      $this->assertSame([], $this->validateValue('10.0.0.0/8'), $validate_mode);
      $this->assertSame(['This value is not a valid CIDR notation.'], $this->validateValue('10.0.0.0'), $validate_mode);

      $this->setRule('cidr_constraint_rule', [
        'version' => '6',
        'validate_mode' => $validate_mode,
      ]);
      $this->assertSame([], $this->validateValue('2001:db8::/32'), $validate_mode);
      $this->assertSame(['The value of the netmask should be between 0 and 128.'], $this->validateValue('2001:db8::/129'), $validate_mode);

      $this->setRule('cidr_constraint_rule', [
        'version' => '6',
        'message' => 'Not a CIDR.',
        'netmaskRangeViolationMessage' => 'Netmask from %min to %max.',
        'validate_mode' => $validate_mode,
      ]);
      $this->assertSame([], $this->validateValue('2001:db8::/32'), $validate_mode);
      $this->assertSame(['Not a CIDR.'], $this->validateValue('2001:db8::'), $validate_mode);
      $this->assertSame(['Netmask from 0 to 128.'], $this->validateValue('2001:db8::/129'), $validate_mode);
    }
  }

  /**
   * Replaces the rule set of the article with a rule set that has one rule.
   *
   * @param string $rule_id
   *   The plugin ID of the rule.
   * @param array $data
   *   The configuration of the rule.
   */
  protected function setRule(string $rule_id, array $data): void {
    if ($rule_set = $this->ruleSetStorage()->load('node_article')) {
      $rule_set->delete();
    }
    $rule_set = $this->ruleSetStorage()->create([
      'name' => 'node_article',
      'label' => 'Article',
      'entity_type' => 'node',
      'bundle' => 'article',
    ]);
    $rule_set->addFieldValidationRule([
      'id' => $rule_id,
      'title' => $rule_id,
      'weight' => 1,
      'field_name' => self::FIELD_NAME,
      'column' => 'value',
      'data' => $data,
    ]);
    $rule_set->save();
    // The rule set attaches its constraints when the field definitions are
    // built.
    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();
  }

  /**
   * Validates an article that has the given value in the field.
   *
   * @param string $value
   *   The field value.
   *
   * @return string[]
   *   The violation messages as plain text.
   */
  protected function validateValue(string $value): array {
    $node = $this->nodeStorage()->create([
      'type' => 'article',
      'title' => 'test',
      self::FIELD_NAME => $value,
    ]);
    $messages = [];
    foreach ($node->validate() as $violation) {
      $messages[] = Html::decodeEntities(strip_tags((string) $violation->getMessage()));
    }
    return $messages;
  }

}
