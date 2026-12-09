<?php

declare(strict_types=1);

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraints\GreaterThanValidator;

/**
 * Validates the GreaterThan constraint, comparing numbers as numbers.
 */
class GreaterThanConstraintValidator extends GreaterThanValidator {

  use NumericComparedValueTrait;

}
