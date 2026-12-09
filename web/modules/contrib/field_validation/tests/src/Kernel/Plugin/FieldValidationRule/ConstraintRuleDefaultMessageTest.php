<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Kernel\Plugin\FieldValidationRule;

use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Tests\field_validation\Kernel\FieldValidationKernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the messages a rule saved from its untouched configuration form shows.
 *
 * The configuration forms prefill every message element with a copy of the
 * constraint's default message, which is stored with the rule when the
 * administrator does not change it. These copies must describe the same
 * failure as the constraint's own default message.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class ConstraintRuleDefaultMessageTest extends FieldValidationKernelTestBase {

  /**
   * Rules, settings, an invalid value and the message expected for it.
   *
   * Each row holds: the rule plugin ID, the field type, the non-message form
   * values, an invalid value, the expected plain text message and the field
   * cardinality.
   *
   * @return array<string, array{string, string, array, mixed, string, int}>
   *   The test cases.
   */
  public static function defaultMessageProvider(): array {
    $unlimited = FieldStorageDefinitionInterface::CARDINALITY_UNLIMITED;
    return [
      'bic_constraint_rule' => [
        'bic_constraint_rule',
        'string',
        [],
        'DEUT12FF',
        'This is not a valid Business Identifier Code (BIC).',
        1,
      ],
      'blank_constraint_rule' => ['blank_constraint_rule', 'string', [], 'not blank', 'This value should be blank.', 1],
      'card_scheme_constraint_rule' => [
        'card_scheme_constraint_rule',
        'string',
        ['schemes' => ['VISA' => 'VISA']],
        '5555555555554444',
        'Unsupported card type or invalid card number.',
        1,
      ],
      'cidr_constraint_rule' => [
        'cidr_constraint_rule',
        'string',
        ['version' => '4'],
        'not-a-cidr',
        'This value is not a valid CIDR notation.',
        1,
      ],
      'cidr_constraint_rule: netmask' => [
        'cidr_constraint_rule',
        'string',
        ['version' => '6'],
        '2001:db8::/129',
        'The value of the netmask should be between 0 and 128.',
        1,
      ],
      'count_constraint_rule: min' => [
        'count_constraint_rule',
        'string',
        ['min' => '2', 'max' => ''],
        ['a'],
        'This collection should contain 2 elements or more.',
        $unlimited,
      ],
      'count_constraint_rule: max' => [
        'count_constraint_rule',
        'string',
        ['min' => '', 'max' => '1'],
        ['a', 'b'],
        'This collection should contain 1 element or less.',
        $unlimited,
      ],
      'count_constraint_rule: exact' => [
        'count_constraint_rule',
        'string',
        ['min' => '2', 'max' => '2'],
        ['a'],
        'This collection should contain exactly 2 elements.',
        $unlimited,
      ],
      'country_constraint_rule' => [
        'country_constraint_rule',
        'string',
        [],
        'ZZ',
        'This value is not a valid country.',
        1,
      ],
      'css_color_constraint_rule' => [
        'css_color_constraint_rule',
        'string',
        ['formats' => ['hex_long' => 'hex_long']],
        'red',
        'This value is not a valid CSS color.',
        1,
      ],
      'currency_constraint_rule' => [
        'currency_constraint_rule',
        'string',
        [],
        'EURO',
        'This value is not a valid currency.',
        1,
      ],
      'date_constraint_rule' => [
        'date_constraint_rule',
        'string',
        [],
        '2023-02-30',
        'This value is not a valid date.',
        1,
      ],
      'date_time_constraint_rule' => [
        'date_time_constraint_rule',
        'string',
        [],
        '2024-01-31',
        'This value is not a valid datetime.',
        1,
      ],
      'divisible_by_constraint_rule' => [
        'divisible_by_constraint_rule',
        'integer',
        ['value' => '5'],
        7,
        'This value should be a multiple of 5.',
        1,
      ],
      'email_constraint_rule' => [
        'email_constraint_rule',
        'string',
        [],
        'not-an-email',
        'This value is not a valid email address.',
        1,
      ],
      'equal_to_constraint_rule' => [
        'equal_to_constraint_rule',
        'string',
        ['value' => 'yes'],
        'no',
        'This value should be equal to "yes".',
        1,
      ],
      'expression_constraint_rule' => [
        'expression_constraint_rule',
        'integer',
        ['expression' => 'value > 5'],
        5,
        'This value is not valid.',
        1,
      ],
      'false_constraint_rule' => ['false_constraint_rule', 'boolean', [], 1, 'This value should be false.', 1],
      'greater_than_constraint_rule' => [
        'greater_than_constraint_rule',
        'integer',
        ['value' => '10'],
        10,
        'This value should be greater than 10.',
        1,
      ],
      'greater_than_or_equal_constraint_rule' => [
        'greater_than_or_equal_constraint_rule',
        'integer',
        ['value' => '10'],
        9,
        'This value should be greater than or equal to 10.',
        1,
      ],
      'hostname_constraint_rule' => [
        'hostname_constraint_rule',
        'string',
        [],
        'not a hostname',
        'This value is not a valid hostname.',
        1,
      ],
      'iban_constraint_rule' => [
        'iban_constraint_rule',
        'string',
        [],
        'DE89370400440532013001',
        'This is not a valid International Bank Account Number (IBAN).',
        1,
      ],
      'identical_to_constraint_rule' => [
        'identical_to_constraint_rule',
        'string',
        ['value' => 'yes'],
        'Yes',
        'This value should be identical to string "yes".',
        1,
      ],
      'ip_constraint_rule' => ['ip_constraint_rule', 'string', [], '::1', 'This is not a valid IP address.', 1],
      'isbn_constraint_rule' => [
        'isbn_constraint_rule',
        'string',
        [],
        '0306406153',
        'This value is not a valid ISBN.',
        1,
      ],
      'isin_constraint_rule' => [
        'isin_constraint_rule',
        'string',
        [],
        'US0378331006',
        'This value is not a valid International Securities Identification Number (ISIN).',
        1,
      ],
      'issn_constraint_rule' => [
        'issn_constraint_rule',
        'string',
        [],
        '0378-5956',
        'This value is not a valid ISSN.',
        1,
      ],
      'json_constraint_rule' => ['json_constraint_rule', 'string', [], '{a:1}', 'This value should be valid JSON.', 1],
      'language_constraint_rule' => [
        'language_constraint_rule',
        'string',
        [],
        'not-a-language',
        'This value is not a valid language.',
        1,
      ],
      'length_constraint_rule: min' => [
        'length_constraint_rule',
        'string',
        ['min' => '3', 'max' => ''],
        'ab',
        'This value is too short. It should have 3 characters or more.',
        1,
      ],
      'length_constraint_rule: max' => [
        'length_constraint_rule',
        'string',
        ['min' => '', 'max' => '1'],
        'ab',
        'This value is too long. It should have 1 character or less.',
        1,
      ],
      'length_constraint_rule: exact' => [
        'length_constraint_rule',
        'string',
        ['min' => '3', 'max' => '3'],
        'ab',
        'This value should have exactly 3 characters.',
        1,
      ],
      'less_than_constraint_rule' => [
        'less_than_constraint_rule',
        'integer',
        ['value' => '10'],
        10,
        'This value should be less than 10.',
        1,
      ],
      'less_than_or_equal_constraint_rule' => [
        'less_than_or_equal_constraint_rule',
        'integer',
        ['value' => '10'],
        11,
        'This value should be less than or equal to 10.',
        1,
      ],
      'locale_constraint_rule' => [
        'locale_constraint_rule',
        'string',
        [],
        'not_a_locale',
        'This value is not a valid locale.',
        1,
      ],
      'luhn_constraint_rule' => ['luhn_constraint_rule', 'string', [], '4111111111111112', 'Invalid card number.', 1],
      'negative_constraint_rule' => ['negative_constraint_rule', 'integer', [], 0, 'This value should be negative.', 1],
      'negative_or_zero_constraint_rule' => [
        'negative_or_zero_constraint_rule',
        'integer',
        [],
        1,
        'This value should be either negative or zero.',
        1,
      ],
      'not_blank_constraint_rule' => [
        'not_blank_constraint_rule',
        'string',
        [],
        '',
        'This value should not be blank.',
        1,
      ],
      'not_equal_to_constraint_rule' => [
        'not_equal_to_constraint_rule',
        'string',
        ['value' => 'no'],
        'no',
        'This value should not be equal to "no".',
        1,
      ],
      'not_identical_to_constraint_rule' => [
        'not_identical_to_constraint_rule',
        'string',
        ['value' => 'no'],
        'no',
        'This value should not be identical to string "no".',
        1,
      ],
      'not_null_constraint_rule' => ['not_null_constraint_rule', 'string', [], [], 'This value should not be null.', 1],
      'null_constraint_rule' => ['null_constraint_rule', 'string', [], 'filled', 'This value should be null.', 1],
      'positive_constraint_rule' => ['positive_constraint_rule', 'integer', [], 0, 'This value should be positive.', 1],
      'positive_or_zero_constraint_rule' => [
        'positive_or_zero_constraint_rule',
        'integer',
        [],
        -1,
        'This value should be either positive or zero.',
        1,
      ],
      'range_constraint_rule: min' => [
        'range_constraint_rule',
        'integer',
        ['min' => '1', 'max' => ''],
        0,
        'This value should be "1" or more.',
        1,
      ],
      'range_constraint_rule: max' => [
        'range_constraint_rule',
        'integer',
        ['min' => '', 'max' => '10'],
        11,
        'This value should be "10" or less.',
        1,
      ],
      'range_constraint_rule: between' => [
        'range_constraint_rule',
        'integer',
        ['min' => '1', 'max' => '10'],
        11,
        'This value should be between "1" and "10".',
        1,
      ],
      'range_constraint_rule: invalid' => [
        'range_constraint_rule',
        'string',
        ['min' => '1', 'max' => '10'],
        'abc',
        'This value should be a valid number.',
        1,
      ],
      'regex_constraint_rule' => [
        'regex_constraint_rule',
        'string',
        ['pattern' => '/^[a-z]+$/'],
        'ABC',
        'This value is not valid.',
        1,
      ],
      'time_constraint_rule' => [
        'time_constraint_rule',
        'string',
        [],
        '24:00:00',
        'This value is not a valid time.',
        1,
      ],
      'true_constraint_rule' => ['true_constraint_rule', 'boolean', [], 0, 'This value should be true.', 1],
      'ulid_constraint_rule' => ['ulid_constraint_rule', 'string', [], 'not-a-ulid', 'This is not a valid ULID.', 1],
      'uuid_constraint_rule' => ['uuid_constraint_rule', 'string', [], 'not-a-uuid', 'This is not a valid UUID.', 1],
    ];
  }

  /**
   * Tests the default message of a rule saved from its untouched form.
   *
   * @dataProvider defaultMessageProvider
   */
  #[DataProvider('defaultMessageProvider')]
  public function testDefaultMessage(string $rule_id, string $field_type, array $values, mixed $invalid_value, string $message, int $cardinality): void {
    $this->createTestField($field_type, $cardinality);
    $this->saveRuleFromForm($rule_id, $values);

    $violations = $this->getFieldViolations($this->createTestEntity($invalid_value));
    $this->assertSame([$message], $this->getViolationMessages($violations));
  }

  /**
   * Tests the default message of the unique field rule.
   */
  public function testUniqueFieldDefaultMessage(): void {
    $this->createTestField('string');
    $this->saveRuleFromForm('unique_field_constraint_rule', []);
    $this->createTestEntity('taken')->save();

    $violations = $this->getFieldViolations($this->createTestEntity('taken'));
    $this->assertSame([
      'A test entity with Field under test taken already exists.',
    ], $this->getViolationMessages($violations));
  }

  /**
   * Submits a rule's configuration form and saves the rule in the rule set.
   *
   * @param string $rule_id
   *   The field validation rule plugin ID.
   * @param array $values
   *   Form values that differ from the form defaults.
   */
  protected function saveRuleFromForm(string $rule_id, array $values): void {
    $rule = $this->createRulePlugin($rule_id);
    $form_state = $this->submitRuleForm($rule, $values);
    $this->assertSame([], $form_state->getErrors());

    $configuration = $rule->getConfiguration();
    $configuration['field_name'] = self::FIELD_NAME;
    $configuration['column'] = 'value';
    $this->addRuleConfiguration($configuration);
  }

}
