<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Kernel\Plugin\FieldValidationRule;

use Drupal\Core\Form\FormState;
use Drupal\Tests\field_validation\Kernel\FieldValidationKernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Validator\Constraint;

/**
 * Tests the configuration of every constraint based field validation rule.
 *
 * Covers the configuration form (build, validate, submit), the rule data it
 * stores, and how that data reaches the constraint: the constraint name, the
 * constraint options and the instantiated constraint plugin.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class ConstraintRuleConfigurationTest extends FieldValidationKernelTestBase {

  /**
   * Rules whose only setting is "message", keyed by constraint plugin ID.
   */
  protected const MESSAGE_ONLY_RULES = [
    'bic_constraint_rule' => 'Bic',
    'blank_constraint_rule' => 'Blank',
    'currency_constraint_rule' => 'SymfonyCurrency',
    'date_constraint_rule' => 'Date',
    'email_constraint_rule' => 'Email',
    'false_constraint_rule' => 'False',
    'hostname_constraint_rule' => 'Hostname',
    'iban_constraint_rule' => 'Iban',
    'isin_constraint_rule' => 'Isin',
    'json_constraint_rule' => 'Json',
    'locale_constraint_rule' => 'Locale',
    'luhn_constraint_rule' => 'Luhn',
    'negative_constraint_rule' => 'Negative',
    'negative_or_zero_constraint_rule' => 'NegativeOrZero',
    'not_blank_constraint_rule' => 'NotBlank',
    'not_null_constraint_rule' => 'NotNull',
    'null_constraint_rule' => 'Null',
    'positive_constraint_rule' => 'Positive',
    'positive_or_zero_constraint_rule' => 'PositiveOrZero',
    'time_constraint_rule' => 'Time',
    'true_constraint_rule' => 'True',
    'ulid_constraint_rule' => 'Ulid',
    'unique_field_constraint_rule' => 'UniqueField',
    'uuid_constraint_rule' => 'Uuid',
  ];

  /**
   * Rules with a "value" and a "message" setting, keyed by constraint ID.
   */
  protected const COMPARISON_RULES = [
    'divisible_by_constraint_rule' => 'DivisibleBy',
    'equal_to_constraint_rule' => 'EqualTo',
    'greater_than_constraint_rule' => 'GreaterThan',
    'greater_than_or_equal_constraint_rule' => 'GreaterThanOrEqual',
    'identical_to_constraint_rule' => 'FieldValidationIdenticalTo',
    'less_than_constraint_rule' => 'LessThan',
    'less_than_or_equal_constraint_rule' => 'LessThanOrEqual',
    'not_equal_to_constraint_rule' => 'NotEqualTo',
    'not_identical_to_constraint_rule' => 'NotIdenticalTo',
  ];

  /**
   * Rules that are validated against the whole field item list.
   */
  protected const FIELD_LEVEL_RULES = [
    'callback_constraint_rule',
    'count_constraint_rule',
    'not_null_constraint_rule',
    'null_constraint_rule',
    'unique_field_constraint_rule',
  ];

  /**
   * Values for required form elements that have no default value.
   */
  protected const REQUIRED_VALUES = [
    'callback_constraint_rule' => ['value' => ConstraintRuleValidationTest::class . '::rejectSecret'],
    'expression_constraint_rule' => ['expression' => 'value > 5'],
    'regex_constraint_rule' => ['pattern' => '/^[a-z]+$/'],
    'length_constraint_rule' => ['min' => '1'],
    'range_constraint_rule' => ['min' => '1'],
    'count_constraint_rule' => ['min' => '1'],
    'divisible_by_constraint_rule' => ['value' => '5'],
    'equal_to_constraint_rule' => ['value' => '5'],
    'greater_than_constraint_rule' => ['value' => '5'],
    'greater_than_or_equal_constraint_rule' => ['value' => '5'],
    'identical_to_constraint_rule' => ['value' => '5'],
    'less_than_constraint_rule' => ['value' => '5'],
    'less_than_or_equal_constraint_rule' => ['value' => '5'],
    'not_equal_to_constraint_rule' => ['value' => '5'],
    'not_identical_to_constraint_rule' => ['value' => '5'],
  ];

  /**
   * Submitted form values and the rule data and options they produce.
   *
   * Each row holds: the rule plugin ID, the expected constraint name, the
   * submitted form values, the expected rule data and the expected
   * constraint options.
   *
   * @return array<string, array{string, string, array, array, array}>
   *   The test cases.
   */
  public static function configurationProvider(): array {
    $cases = [];
    foreach (self::MESSAGE_ONLY_RULES as $rule_id => $constraint) {
      $values = ['validate_mode' => 'direct', 'message' => "Custom $constraint message."];
      $cases[$rule_id] = [$rule_id, $constraint, $values, $values, ['message' => "Custom $constraint message."]];
      // An empty message is dropped so the constraint's own default applies.
      $values = ['validate_mode' => 'default', 'message' => ''];
      $cases["$rule_id: empty message"] = [$rule_id, $constraint, $values, $values, []];
    }
    foreach (self::COMPARISON_RULES as $rule_id => $constraint) {
      $values = ['validate_mode' => 'default', 'value' => '10', 'message' => "Custom $constraint message."];
      $cases[$rule_id] = [
        $rule_id,
        $constraint,
        $values,
        $values,
        ['value' => '10', 'message' => "Custom $constraint message."],
      ];
      // A value of "0" is a meaningful comparison value and must be kept.
      $values = ['validate_mode' => 'default', 'value' => '0', 'message' => ''];
      $cases["$rule_id: zero value"] = [$rule_id, $constraint, $values, $values, ['value' => '0']];
    }

    // Symfony 8 only accepts a callable, so the callback must exist.
    $values = ['validate_mode' => 'default', 'value' => ConstraintRuleValidationTest::class . '::rejectSecret'];
    $cases['callback_constraint_rule'] = [
      'callback_constraint_rule',
      'Callback',
      $values,
      $values,
      ['callback' => [ConstraintRuleValidationTest::class, 'rejectSecret']],
    ];

    $values = [
      'validate_mode' => 'default',
      'schemes' => ['AMEX' => 'AMEX', 'VISA' => 'VISA', 'MIR' => 0],
      'message' => 'Custom CardScheme message.',
    ];
    $data = ['schemes' => ['AMEX', 'VISA']] + $values;
    $cases['card_scheme_constraint_rule'] = [
      'card_scheme_constraint_rule',
      'CardScheme',
      $values,
      $data,
      ['schemes' => ['AMEX', 'VISA'], 'message' => 'Custom CardScheme message.'],
    ];

    $values = [
      'validate_mode' => 'default',
      'version' => '6',
      'message' => 'Custom Cidr message.',
      'netmaskRangeViolationMessage' => '',
    ];
    $cases['cidr_constraint_rule'] = [
      'cidr_constraint_rule',
      'Cidr',
      $values,
      $values,
      ['version' => '6', 'message' => 'Custom Cidr message.'],
    ];

    $values = [
      'validate_mode' => 'default',
      'min' => '2',
      'max' => '',
      'maxMessage' => '',
      'minMessage' => 'Too few.',
      'exactMessage' => '',
    ];
    $cases['count_constraint_rule'] = [
      'count_constraint_rule',
      'Count',
      $values,
      $values,
      ['min' => '2', 'minMessage' => 'Too few.'],
    ];

    // An unchecked checkbox submits 0, which must not be dropped.
    $values = ['validate_mode' => 'default', 'alpha3' => 0, 'message' => ''];
    $cases['country_constraint_rule'] = [
      'country_constraint_rule',
      'SymfonyCountry',
      $values,
      $values,
      ['alpha3' => 0],
    ];
    $values = ['validate_mode' => 'default', 'alpha3' => 1, 'message' => 'Custom Country message.'];
    $cases['country_constraint_rule: alpha3'] = [
      'country_constraint_rule',
      'SymfonyCountry',
      $values,
      $values,
      ['alpha3' => 1, 'message' => 'Custom Country message.'],
    ];

    $values = [
      'validate_mode' => 'default',
      'formats' => ['hex_long' => 'hex_long', 'rgb' => 'rgb', 'hsl' => 0],
      'message' => '',
    ];
    $data = ['formats' => ['hex_long', 'rgb']] + $values;
    $cases['css_color_constraint_rule'] = [
      'css_color_constraint_rule',
      'CssColor',
      $values,
      $data,
      ['formats' => ['hex_long', 'rgb']],
    ];

    $values = ['validate_mode' => 'default', 'format' => 'd.m.Y', 'message' => 'Custom DateTime message.'];
    $cases['date_time_constraint_rule'] = [
      'date_time_constraint_rule',
      'DateTime',
      $values,
      $values,
      ['format' => 'd.m.Y', 'message' => 'Custom DateTime message.'],
    ];

    $values = [
      'validate_mode' => 'default',
      'expression' => 'value in ["a", "b"]',
      'message' => 'Custom Expression message.',
    ];
    $cases['expression_constraint_rule'] = [
      'expression_constraint_rule',
      'Expression',
      $values,
      $values,
      ['expression' => 'value in ["a", "b"]', 'message' => 'Custom Expression message.'],
    ];

    $values = ['validate_mode' => 'default', 'version' => 'all_public', 'message' => 'Custom Ip message.'];
    $cases['ip_constraint_rule'] = [
      'ip_constraint_rule',
      'Ip',
      $values,
      $values,
      ['version' => 'all_public', 'message' => 'Custom Ip message.'],
    ];

    // The "-Select-" type option is an empty string, which is dropped.
    $values = ['validate_mode' => 'default', 'type' => '', 'message' => 'Custom Isbn message.'];
    $cases['isbn_constraint_rule'] = [
      'isbn_constraint_rule',
      'Isbn',
      $values,
      $values,
      ['message' => 'Custom Isbn message.'],
    ];
    $values = ['validate_mode' => 'default', 'type' => 'isbn13', 'message' => ''];
    $cases['isbn_constraint_rule: isbn13'] = ['isbn_constraint_rule', 'Isbn', $values, $values, ['type' => 'isbn13']];

    $values = ['validate_mode' => 'default', 'caseSensitive' => 1, 'requireHyphen' => 0, 'message' => ''];
    $cases['issn_constraint_rule'] = [
      'issn_constraint_rule',
      'Issn',
      $values,
      $values,
      ['caseSensitive' => 1, 'requireHyphen' => 0],
    ];

    $values = ['validate_mode' => 'default', 'alpha3' => 1, 'message' => ''];
    $cases['language_constraint_rule'] = ['language_constraint_rule', 'Language', $values, $values, ['alpha3' => 1]];

    $values = [
      'validate_mode' => 'default',
      'min' => '',
      'max' => '20',
      'maxMessage' => 'Too long.',
      'minMessage' => '',
      'exactMessage' => '',
    ];
    $cases['length_constraint_rule'] = [
      'length_constraint_rule',
      'Length',
      $values,
      $values,
      ['max' => '20', 'maxMessage' => 'Too long.'],
    ];

    $values = [
      'validate_mode' => 'default',
      'min' => '0',
      'max' => '100',
      'maxMessage' => '',
      'minMessage' => '',
      'invalidMessage' => 'Not a number.',
      'notInRangeMessage' => 'Out of range.',
    ];
    $cases['range_constraint_rule'] = [
      'range_constraint_rule',
      'Range',
      $values,
      $values,
      ['min' => '0', 'max' => '100', 'invalidMessage' => 'Not a number.', 'notInRangeMessage' => 'Out of range.'],
    ];

    // An unchecked "match" checkbox becomes FALSE and must be kept.
    $values = ['validate_mode' => 'default', 'pattern' => '/forbidden/', 'match' => 0, 'message' => ''];
    $data = ['match' => FALSE] + $values;
    $cases['regex_constraint_rule'] = [
      'regex_constraint_rule',
      'Regex',
      $values,
      $data,
      ['pattern' => '/forbidden/', 'match' => FALSE],
    ];

    return $cases;
  }

  /**
   * Tests the configuration form round trip into data and constraint options.
   *
   * @dataProvider configurationProvider
   */
  #[DataProvider('configurationProvider')]
  public function testConfiguration(string $rule_id, string $constraint_name, array $values, array $expected_data, array $expected_options): void {
    $rule = $this->createRulePlugin($rule_id);
    $form_state = $this->submitRuleForm($rule, $values);
    $this->assertSame([], $form_state->getErrors());

    $configuration = $rule->getConfiguration();
    $this->assertSame($rule_id, $configuration['id']);
    ksort($expected_data);
    ksort($configuration['data']);
    $this->assertSame($expected_data, $configuration['data']);

    $this->assertSame($constraint_name, $rule->getConstraintName());
    $this->assertSame(!in_array($rule_id, self::FIELD_LEVEL_RULES, TRUE), $rule->isPropertyConstraint());
    $options = $rule->getConstraintOptions();
    ksort($options);
    ksort($expected_options);
    $this->assertSame($expected_options, $options);

    // The options must configure the constraint plugin.
    $constraint = $this->container->get('validation.constraint')->create($constraint_name, $options);
    $this->assertInstanceOf(Constraint::class, $constraint);
    foreach ($options as $option => $value) {
      $this->assertEquals($value, $constraint->{$option}, "Constraint option $option is set.");
    }

    // Saving the rule in a rule set (checked against the config schema) and
    // loading it back yields the same constraint options.
    $configuration['field_name'] = self::FIELD_NAME;
    $configuration['column'] = 'value';
    $uuid = $this->addRuleConfiguration($configuration)->getFieldValidationRules()->getInstanceIds();
    $loaded = $this->container->get('entity_type.manager')
      ->getStorage('field_validation_rule_set')
      ->load(self::RULE_SET)
      ->getFieldValidationRule(reset($uuid));
    $this->assertEquals($expected_options, $loaded->getConstraintOptions());
    $this->assertSame($values['validate_mode'], $loaded->getConfiguration()['data']['validate_mode']);
  }

  /**
   * Tests that every rule's untouched configuration form round-trips.
   *
   * @dataProvider ruleIdProvider
   */
  #[DataProvider('ruleIdProvider')]
  public function testUntouchedForm(string $rule_id): void {
    $rule = $this->createRulePlugin($rule_id);
    $form = $rule->buildConfigurationForm([], new FormState());

    // Every setting has a form element, plus the validate mode.
    $settings = array_keys($rule->defaultConfiguration());
    $elements = array_filter(array_keys($form), static fn ($key) => is_string($key) && !str_starts_with($key, '#'));
    sort($settings);
    sort($elements);
    $this->assertSame($settings, $elements);
    $this->assertSame('select', $form['validate_mode']['#type']);
    $this->assertSame('default', $form['validate_mode']['#default_value']);

    $values = self::REQUIRED_VALUES[$rule_id] ?? [];
    $form_state = $this->submitRuleForm($rule, $values);
    $this->assertSame([], $form_state->getErrors());
    $this->assertSame('default', $rule->getConfiguration()['data']['validate_mode']);

    // Building the form again shows the submitted values.
    $submitted = $form_state->getValues();
    $rebuilt = $this->getFormDefaultValues($this->createRulePlugin($rule_id, $rule->getConfiguration())->buildConfigurationForm([], $form_state));
    $this->assertEquals($submitted, $rebuilt);

    // The untouched form yields a constraint that can be instantiated.
    $constraint = $this->container->get('validation.constraint')->create($rule->getConstraintName(), $rule->getConstraintOptions());
    $this->assertInstanceOf(Constraint::class, $constraint);
  }

  /**
   * Form values the configuration form validation must accept or reject.
   *
   * @return array<string, array{string, array, string[]}>
   *   Rows of: rule plugin ID, submitted values, expected error element names.
   */
  public static function formValidationProvider(): array {
    $cases = [];
    foreach (['length_constraint_rule', 'range_constraint_rule', 'count_constraint_rule'] as $rule_id) {
      $cases["$rule_id: neither"] = [$rule_id, ['min' => '', 'max' => ''], ['min']];
      $cases["$rule_id: min"] = [$rule_id, ['min' => '0', 'max' => ''], []];
      $cases["$rule_id: max"] = [$rule_id, ['min' => '', 'max' => '0'], []];
      $cases["$rule_id: both"] = [$rule_id, ['min' => '1', 'max' => '5'], []];
    }
    $cases['regex_constraint_rule: missing delimiters'] = [
      'regex_constraint_rule',
      ['pattern' => '^[a-z]+$'],
      ['pattern'],
    ];
    $cases['regex_constraint_rule: unbalanced'] = ['regex_constraint_rule', ['pattern' => '/([a-z]/'], ['pattern']];
    $cases['regex_constraint_rule: valid'] = ['regex_constraint_rule', ['pattern' => '/^[a-z]+$/i'], []];
    // An empty pattern is left to the element's #required validation.
    $cases['regex_constraint_rule: empty'] = ['regex_constraint_rule', ['pattern' => ''], []];
    return $cases;
  }

  /**
   * Tests validateConfigurationForm() of the rules that implement it.
   *
   * @dataProvider formValidationProvider
   */
  #[DataProvider('formValidationProvider')]
  public function testFormValidation(string $rule_id, array $values, array $expected_errors): void {
    $rule = $this->createRulePlugin($rule_id);
    $before = $rule->getConfiguration();
    $form_state = $this->submitRuleForm($rule, $values);
    $this->assertSame($expected_errors, array_keys($form_state->getErrors()));
    if ($expected_errors) {
      // The configuration is untouched when validation fails.
      $this->assertSame($before, $rule->getConfiguration());
    }
    else {
      $this->assertEquals($values, array_intersect_key($rule->getConfiguration()['data'], $values));
    }
  }

  /**
   * Tests that the providers cover every constraint rule plugin.
   */
  public function testAllRulesCovered(): void {
    $covered = array_unique(array_column(static::configurationProvider(), 0));
    sort($covered);
    $this->assertSame($this->getConstraintRuleIds(), $covered);
    $this->assertSame($this->getConstraintRuleIds(), array_keys(static::ruleIdProvider()));
  }

  /**
   * Provides the ID of every constraint rule plugin.
   *
   * @return array<string, array{string}>
   *   The rule plugin IDs.
   */
  public static function ruleIdProvider(): array {
    $ids = array_merge(
      array_keys(self::MESSAGE_ONLY_RULES),
      array_keys(self::COMPARISON_RULES),
      [
        'callback_constraint_rule',
        'card_scheme_constraint_rule',
        'cidr_constraint_rule',
        'count_constraint_rule',
        'country_constraint_rule',
        'css_color_constraint_rule',
        'date_time_constraint_rule',
        'expression_constraint_rule',
        'ip_constraint_rule',
        'isbn_constraint_rule',
        'issn_constraint_rule',
        'language_constraint_rule',
        'length_constraint_rule',
        'range_constraint_rule',
        'regex_constraint_rule',
      ],
    );
    sort($ids);
    return array_combine($ids, array_map(static fn (string $id): array => [$id], $ids));
  }

}
