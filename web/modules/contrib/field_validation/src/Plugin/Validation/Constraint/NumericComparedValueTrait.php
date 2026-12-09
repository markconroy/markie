<?php

declare(strict_types=1);

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\AbstractComparison;

/**
 * Compares a number against the number a configured value represents.
 *
 * Rule values come from a textfield and are always strings, so "10" would
 * never be identical to 10 and messages would show the value in quotes.
 */
trait NumericComparedValueTrait {

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $value, Constraint $constraint): void {
    if ($constraint instanceof AbstractComparison && (is_int($value) || is_float($value)) && is_string($constraint->value) && is_numeric($constraint->value)) {
      $constraint = clone $constraint;
      $constraint->value = is_float($value) ? (float) $constraint->value : $constraint->value + 0;
    }
    parent::validate($value, $constraint);
  }

}
