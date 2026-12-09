<?php

declare(strict_types=1);

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraints\GreaterThanOrEqualValidator;

/**
 * Validates the GreaterThanOrEqual constraint, comparing numbers as numbers.
 */
class GreaterThanOrEqualConstraintValidator extends GreaterThanOrEqualValidator {

  use NumericComparedValueTrait;

}
