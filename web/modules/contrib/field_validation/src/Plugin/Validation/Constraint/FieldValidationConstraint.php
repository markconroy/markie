<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Attribute\HasNamedArguments;
use Symfony\Component\Validator\Constraint as SymfonyConstraint;

/**
 * Checks field validation constraint.
 */
#[Constraint(
  id: 'FieldValidationConstraint',
  label: new TranslatableMarkup('Field Validation Constraint'),
)]
class FieldValidationConstraint extends SymfonyConstraint {

  /**
   * The ruleset name.
   *
   * @var string|null
   */
  // phpcs:ignore Drupal.NamingConventions.ValidVariableName.LowerCamelName
  public ?string $ruleset_name = NULL;

  /**
   * The rule UUID.
   *
   * @var string|null
   */
  // phpcs:ignore Drupal.NamingConventions.ValidVariableName.LowerCamelName
  public ?string $rule_uuid = NULL;

  /**
   * Constructs a FieldValidationConstraint.
   *
   * The snake_case parameter names match the option keys used when the
   * constraint is added to a field definition, for example
   * addConstraint('FieldValidationConstraint', ['ruleset_name' => 'x']).
   * Drupal 11.3 and later pass them as named arguments, older versions pass
   * them as an array in $options.
   *
   * @param mixed $options
   *   The options as an array, or one value for both the rule set and the
   *   rule, as passed by Drupal versions before 11.3.
   * @param string|null $ruleset_name
   *   The ruleset name.
   * @param string|null $rule_uuid
   *   The rule UUID.
   * @param array|null $groups
   *   The validation groups.
   * @param mixed $payload
   *   Domain-specific data attached to the constraint.
   */
  #[HasNamedArguments]
  // phpcs:ignore Drupal.NamingConventions.ValidVariableName.LowerCamelName
  public function __construct(mixed $options = NULL, ?string $ruleset_name = NULL, ?string $rule_uuid = NULL, ?array $groups = NULL, mixed $payload = NULL) {
    if (is_array($options)) {
      $ruleset_name ??= $options['ruleset_name'] ?? NULL;
      $rule_uuid ??= $options['rule_uuid'] ?? NULL;
      $groups ??= $options['groups'] ?? NULL;
      $payload ??= $options['payload'] ?? NULL;
    }
    elseif ($options !== NULL) {
      $ruleset_name ??= $options;
      $rule_uuid ??= $options;
    }
    parent::__construct(groups: $groups, payload: $payload);
    $this->ruleset_name = $ruleset_name;
    $this->rule_uuid = $rule_uuid;
  }

}
