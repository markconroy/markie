<?php

namespace Drupal\field_validation;

use Symfony\Component\Validator\Attribute\HasNamedArguments;

/**
 * Provides the constructor of the comparison constraints of this module.
 *
 * The class that uses this trait extends a Symfony comparison constraint and
 * defines the DEFAULT_MESSAGE constant.
 */
trait ComparisonConstraintTrait {

  /**
   * Constructs a comparison constraint.
   *
   * Drupal 11.3 and later pass the options as named arguments, older versions
   * pass them as an array in $value.
   *
   * @param mixed $value
   *   The value to compare against, or the options as an array, as passed by
   *   Drupal versions before 11.3.
   * @param string|null $propertyPath
   *   The property path of the value to compare against.
   * @param string|null $message
   *   The violation message.
   * @param array|null $groups
   *   The validation groups.
   * @param mixed $payload
   *   Domain-specific data attached to the constraint.
   */
  #[HasNamedArguments]
  public function __construct(
    mixed $value = NULL,
    ?string $propertyPath = NULL,
    ?string $message = NULL,
    ?array $groups = NULL,
    mixed $payload = NULL,
  ) {
    if (is_array($value)) {
      $options = $value;
      $value = $options['value'] ?? NULL;
      $propertyPath ??= $options['propertyPath'] ?? NULL;
      $message ??= $options['message'] ?? NULL;
      $groups ??= $options['groups'] ?? NULL;
      $payload ??= $options['payload'] ?? NULL;
    }

    parent::__construct($value, $propertyPath, $message ?? static::DEFAULT_MESSAGE, $groups, $payload);
  }

}
