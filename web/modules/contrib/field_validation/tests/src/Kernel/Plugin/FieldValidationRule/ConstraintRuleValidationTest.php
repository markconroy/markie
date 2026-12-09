<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Kernel\Plugin\FieldValidationRule;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Tests\field_validation\Kernel\FieldValidationKernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Validates entities against every constraint based field validation rule.
 *
 * Each rule is attached to a field through a rule set, in both the "default"
 * mode (delegated through FieldValidationConstraint) and the "direct" mode
 * (the constraint is attached to the field definition by
 * hook_entity_bundle_field_info_alter()). A valid value must not raise a
 * violation; an invalid value must raise one carrying the custom message
 * configured on the rule.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class ConstraintRuleValidationTest extends FieldValidationKernelTestBase {

  /**
   * The message the test callback adds.
   */
  protected const CALLBACK_MESSAGE = 'Callback rejected the value.';

  /**
   * Rules and values to validate.
   *
   * Each row holds: the rule plugin ID, the field type to attach it to, the
   * rule data, a valid value, an invalid value, the message expected for the
   * invalid value and the field cardinality.
   *
   * @return array<string, array{string, string, array, mixed, mixed, string, int}>
   *   The test cases, keyed by rule plugin ID.
   */
  public static function ruleProvider(): array {
    $unlimited = FieldStorageDefinitionInterface::CARDINALITY_UNLIMITED;
    return [
      'bic_constraint_rule' => [
        'bic_constraint_rule',
        'string',
        ['message' => 'Custom Bic message.'],
        'DEUTDEFF',
        'DEUT12FF',
        'Custom Bic message.',
        1,
      ],
      'blank_constraint_rule' => [
        'blank_constraint_rule',
        'string',
        ['message' => 'Custom Blank message.'],
        '',
        'not blank',
        'Custom Blank message.',
        1,
      ],
      'callback_constraint_rule' => [
        'callback_constraint_rule',
        'string',
        ['value' => self::class . '::rejectSecret'],
        'ordinary',
        'secret',
        self::CALLBACK_MESSAGE,
        1,
      ],
      'card_scheme_constraint_rule' => [
        'card_scheme_constraint_rule',
        'string',
        ['schemes' => ['VISA'], 'message' => 'Custom CardScheme message.'],
        '4111111111111111',
        '5555555555554444',
        'Custom CardScheme message.',
        1,
      ],
      'cidr_constraint_rule' => [
        'cidr_constraint_rule',
        'string',
        ['version' => '4', 'message' => 'Custom Cidr message.'],
        '192.168.0.0/24',
        '2001:db8::/32',
        'Custom Cidr message.',
        1,
      ],
      'count_constraint_rule' => [
        'count_constraint_rule',
        'string',
        ['min' => '2', 'max' => '3', 'minMessage' => 'Custom Count min message.'],
        ['a', 'b'],
        ['a'],
        'Custom Count min message.',
        $unlimited,
      ],
      'country_constraint_rule' => [
        'country_constraint_rule',
        'string',
        ['alpha3' => FALSE, 'message' => 'Custom Country message.'],
        'DE',
        'ZZ',
        'Custom Country message.',
        1,
      ],
      'css_color_constraint_rule' => [
        'css_color_constraint_rule',
        'string',
        ['formats' => ['hex_long'], 'message' => 'Custom CssColor message.'],
        '#ff0000',
        'red',
        'Custom CssColor message.',
        1,
      ],
      'currency_constraint_rule' => [
        'currency_constraint_rule',
        'string',
        ['message' => 'Custom Currency message.'],
        'EUR',
        'EURO',
        'Custom Currency message.',
        1,
      ],
      'date_constraint_rule' => [
        'date_constraint_rule',
        'string',
        ['message' => 'Custom Date message.'],
        '2024-02-29',
        '2023-02-30',
        'Custom Date message.',
        1,
      ],
      'date_time_constraint_rule' => [
        'date_time_constraint_rule',
        'string',
        ['format' => 'Y-m-d H:i', 'message' => 'Custom DateTime message.'],
        '2024-01-31 12:30',
        '2024-01-31',
        'Custom DateTime message.',
        1,
      ],
      'divisible_by_constraint_rule' => [
        'divisible_by_constraint_rule',
        'integer',
        ['value' => '5', 'message' => 'Custom DivisibleBy message.'],
        10,
        7,
        'Custom DivisibleBy message.',
        1,
      ],
      'email_constraint_rule' => [
        'email_constraint_rule',
        'string',
        ['message' => 'Custom Email message.'],
        'user@example.com',
        'not-an-email',
        'Custom Email message.',
        1,
      ],
      'equal_to_constraint_rule' => [
        'equal_to_constraint_rule',
        'string',
        ['value' => 'yes', 'message' => 'Custom EqualTo message.'],
        'yes',
        'no',
        'Custom EqualTo message.',
        1,
      ],
      'expression_constraint_rule' => [
        'expression_constraint_rule',
        'integer',
        ['expression' => 'value > 5', 'message' => 'Custom Expression message.'],
        6,
        5,
        'Custom Expression message.',
        1,
      ],
      'false_constraint_rule' => [
        'false_constraint_rule',
        'boolean',
        ['message' => 'Custom IsFalse message.'],
        0,
        1,
        'Custom IsFalse message.',
        1,
      ],
      'greater_than_constraint_rule' => [
        'greater_than_constraint_rule',
        'integer',
        ['value' => '10', 'message' => 'Custom GreaterThan message.'],
        11,
        10,
        'Custom GreaterThan message.',
        1,
      ],
      'greater_than_or_equal_constraint_rule' => [
        'greater_than_or_equal_constraint_rule',
        'integer',
        ['value' => '10', 'message' => 'Custom GreaterThanOrEqual message.'],
        10,
        9,
        'Custom GreaterThanOrEqual message.',
        1,
      ],
      'hostname_constraint_rule' => [
        'hostname_constraint_rule',
        'string',
        ['message' => 'Custom Hostname message.'],
        'example.com',
        'not a hostname',
        'Custom Hostname message.',
        1,
      ],
      'iban_constraint_rule' => [
        'iban_constraint_rule',
        'string',
        ['message' => 'Custom Iban message.'],
        'DE89370400440532013000',
        'DE89370400440532013001',
        'Custom Iban message.',
        1,
      ],
      'identical_to_constraint_rule' => [
        'identical_to_constraint_rule',
        'string',
        ['value' => 'yes', 'message' => 'Custom IdenticalTo message.'],
        'yes',
        'Yes',
        'Custom IdenticalTo message.',
        1,
      ],
      'ip_constraint_rule' => [
        'ip_constraint_rule',
        'string',
        ['version' => '4', 'message' => 'Custom Ip message.'],
        '192.168.0.1',
        '::1',
        'Custom Ip message.',
        1,
      ],
      'isbn_constraint_rule' => [
        'isbn_constraint_rule',
        'string',
        ['type' => 'isbn10', 'message' => 'Custom Isbn message.'],
        '0306406152',
        '9780306406157',
        'Custom Isbn message.',
        1,
      ],
      'isin_constraint_rule' => [
        'isin_constraint_rule',
        'string',
        ['message' => 'Custom Isin message.'],
        'US0378331005',
        'US0378331006',
        'Custom Isin message.',
        1,
      ],
      'issn_constraint_rule' => [
        'issn_constraint_rule',
        'string',
        ['caseSensitive' => FALSE, 'requireHyphen' => TRUE, 'message' => 'Custom Issn message.'],
        '0378-5955',
        '03785955',
        'Custom Issn message.',
        1,
      ],
      'json_constraint_rule' => [
        'json_constraint_rule',
        'string',
        ['message' => 'Custom Json message.'],
        '{"a":1}',
        '{a:1}',
        'Custom Json message.',
        1,
      ],
      'language_constraint_rule' => [
        'language_constraint_rule',
        'string',
        ['alpha3' => TRUE, 'message' => 'Custom Language message.'],
        'deu',
        'de',
        'Custom Language message.',
        1,
      ],
      'length_constraint_rule' => [
        'length_constraint_rule',
        'string',
        ['min' => '3', 'max' => '', 'minMessage' => 'Custom Length min message.'],
        'abc',
        'ab',
        'Custom Length min message.',
        1,
      ],
      'less_than_constraint_rule' => [
        'less_than_constraint_rule',
        'integer',
        ['value' => '10', 'message' => 'Custom LessThan message.'],
        9,
        10,
        'Custom LessThan message.',
        1,
      ],
      'less_than_or_equal_constraint_rule' => [
        'less_than_or_equal_constraint_rule',
        'integer',
        ['value' => '10', 'message' => 'Custom LessThanOrEqual message.'],
        10,
        11,
        'Custom LessThanOrEqual message.',
        1,
      ],
      'locale_constraint_rule' => [
        'locale_constraint_rule',
        'string',
        ['message' => 'Custom Locale message.'],
        'de_CH',
        'not_a_locale',
        'Custom Locale message.',
        1,
      ],
      'luhn_constraint_rule' => [
        'luhn_constraint_rule',
        'string',
        ['message' => 'Custom Luhn message.'],
        '4111111111111111',
        '4111111111111112',
        'Custom Luhn message.',
        1,
      ],
      'negative_constraint_rule' => [
        'negative_constraint_rule',
        'integer',
        ['message' => 'Custom Negative message.'],
        -1,
        0,
        'Custom Negative message.',
        1,
      ],
      'negative_or_zero_constraint_rule' => [
        'negative_or_zero_constraint_rule',
        'integer',
        ['message' => 'Custom NegativeOrZero message.'],
        0,
        1,
        'Custom NegativeOrZero message.',
        1,
      ],
      'not_blank_constraint_rule' => [
        'not_blank_constraint_rule',
        'string',
        ['message' => 'Custom NotBlank message.'],
        'filled',
        '',
        'Custom NotBlank message.',
        1,
      ],
      'not_equal_to_constraint_rule' => [
        'not_equal_to_constraint_rule',
        'string',
        ['value' => 'no', 'message' => 'Custom NotEqualTo message.'],
        'yes',
        'no',
        'Custom NotEqualTo message.',
        1,
      ],
      'not_identical_to_constraint_rule' => [
        'not_identical_to_constraint_rule',
        'string',
        ['value' => 'no', 'message' => 'Custom NotIdenticalTo message.'],
        'No',
        'no',
        'Custom NotIdenticalTo message.',
        1,
      ],
      'not_null_constraint_rule' => [
        'not_null_constraint_rule',
        'string',
        ['message' => 'Custom NotNull message.'],
        'filled',
        [],
        'Custom NotNull message.',
        1,
      ],
      'null_constraint_rule' => [
        'null_constraint_rule',
        'string',
        ['message' => 'Custom IsNull message.'],
        [],
        'filled',
        'Custom IsNull message.',
        1,
      ],
      'positive_constraint_rule' => [
        'positive_constraint_rule',
        'integer',
        ['message' => 'Custom Positive message.'],
        1,
        0,
        'Custom Positive message.',
        1,
      ],
      'positive_or_zero_constraint_rule' => [
        'positive_or_zero_constraint_rule',
        'integer',
        ['message' => 'Custom PositiveOrZero message.'],
        0,
        -1,
        'Custom PositiveOrZero message.',
        1,
      ],
      'range_constraint_rule' => [
        'range_constraint_rule',
        'integer',
        ['min' => '1', 'max' => '10', 'notInRangeMessage' => 'Custom Range message.'],
        10,
        11,
        'Custom Range message.',
        1,
      ],
      'regex_constraint_rule' => [
        'regex_constraint_rule',
        'string',
        ['pattern' => '/^[a-z]+$/', 'match' => TRUE, 'message' => 'Custom Regex message.'],
        'abc',
        'ABC',
        'Custom Regex message.',
        1,
      ],
      'time_constraint_rule' => [
        'time_constraint_rule',
        'string',
        ['message' => 'Custom Time message.'],
        '23:59:59',
        '24:00:00',
        'Custom Time message.',
        1,
      ],
      'true_constraint_rule' => [
        'true_constraint_rule',
        'boolean',
        ['message' => 'Custom IsTrue message.'],
        1,
        0,
        'Custom IsTrue message.',
        1,
      ],
      'ulid_constraint_rule' => [
        'ulid_constraint_rule',
        'string',
        ['message' => 'Custom Ulid message.'],
        '01ARZ3NDEKTSV4RRFFQ69G5FAV',
        '01ARZ3NDEKTSV4RRFFQ69G5FAVX',
        'Custom Ulid message.',
        1,
      ],
      'uuid_constraint_rule' => [
        'uuid_constraint_rule',
        'string',
        ['message' => 'Custom Uuid message.'],
        '216fff40-98d9-11e3-a5e2-0800200c9a66',
        '216fff40-98d9-11e3-a5e2-0800200c9a6',
        'Custom Uuid message.',
        1,
      ],
    ];
  }

  /**
   * Tests a rule in the default (delegated) validate mode.
   *
   * @dataProvider ruleProvider
   */
  #[DataProvider('ruleProvider')]
  public function testDefaultMode(string $rule_id, string $field_type, array $data, mixed $valid_value, mixed $invalid_value, string $message, int $cardinality): void {
    $this->assertRuleValidation('default', $rule_id, $field_type, $data, $valid_value, $invalid_value, $message, $cardinality);
  }

  /**
   * Tests a rule in the direct validate mode.
   *
   * @dataProvider ruleProvider
   */
  #[DataProvider('ruleProvider')]
  public function testDirectMode(string $rule_id, string $field_type, array $data, mixed $valid_value, mixed $invalid_value, string $message, int $cardinality): void {
    $this->assertRuleValidation('direct', $rule_id, $field_type, $data, $valid_value, $invalid_value, $message, $cardinality);
  }

  /**
   * Tests the unique field rule, which needs an existing entity to collide.
   *
   * @testWith ["default"]
   *           ["direct"]
   */
  #[TestWith(['default'])]
  #[TestWith(['direct'])]
  public function testUniqueFieldRule(string $validate_mode): void {
    $this->createTestField('string');
    $this->addRule('unique_field_constraint_rule', ['message' => 'Custom UniqueField message.'], $validate_mode);
    $this->createTestEntity('taken')->save();

    $this->assertSame([], $this->getFieldViolations($this->createTestEntity('free')));
    $this->assertSame([
      'Custom UniqueField message.',
    ], $this->getViolationMessages($this->getFieldViolations($this->createTestEntity('taken'))));
  }

  /**
   * Tests that every constraint rule plugin is covered by this test.
   */
  public function testAllRulesCovered(): void {
    $covered = array_keys(static::ruleProvider());
    $covered[] = 'unique_field_constraint_rule';
    sort($covered);
    $this->assertSame($this->getConstraintRuleIds(), $covered);
  }

  /**
   * Asserts that a rule accepts a valid value and rejects an invalid one.
   *
   * @param string $validate_mode
   *   The validate mode.
   * @param string $rule_id
   *   The field validation rule plugin ID.
   * @param string $field_type
   *   The field type of the field under test.
   * @param array $data
   *   The rule data.
   * @param mixed $valid_value
   *   A field value that passes the rule.
   * @param mixed $invalid_value
   *   A field value that fails the rule.
   * @param string $message
   *   The expected violation message for the invalid value.
   * @param int $cardinality
   *   The cardinality of the field under test.
   */
  protected function assertRuleValidation(string $validate_mode, string $rule_id, string $field_type, array $data, mixed $valid_value, mixed $invalid_value, string $message, int $cardinality): void {
    $this->createTestField($field_type, $cardinality);
    $this->addRule($rule_id, $data, $validate_mode);

    $violations = $this->getFieldViolations($this->createTestEntity($valid_value));
    $this->assertSame([], $this->getViolationMessages($violations), 'The valid value passes.');

    $violations = $this->getFieldViolations($this->createTestEntity($invalid_value));
    $this->assertSame([
      $message,
    ], $this->getViolationMessages($violations), 'The invalid value fails with the configured message.');
  }

  /**
   * Static callback for the callback rule, rejecting the value "secret".
   *
   * @param \Drupal\Core\Field\FieldItemListInterface $items
   *   The field items; the callback rule is a field level constraint.
   * @param \Symfony\Component\Validator\Context\ExecutionContextInterface $context
   *   The execution context.
   * @param mixed $payload
   *   The constraint payload.
   */
  public static function rejectSecret(FieldItemListInterface $items, ExecutionContextInterface $context, mixed $payload): void {
    if ($items->value === 'secret') {
      $context->addViolation(self::CALLBACK_MESSAGE);
    }
  }

}
