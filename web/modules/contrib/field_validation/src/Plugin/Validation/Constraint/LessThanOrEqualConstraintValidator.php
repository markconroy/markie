<?php

declare(strict_types=1);

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraints\LessThanOrEqualValidator;

/**
 * Validates the LessThanOrEqual constraint, comparing numbers as numbers.
 */
class LessThanOrEqualConstraintValidator extends LessThanOrEqualValidator {

  use NumericComparedValueTrait;

}
