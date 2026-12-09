<?php

declare(strict_types=1);

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraints\NotEqualToValidator;

/**
 * Validates the NotEqualTo constraint, comparing numbers as numbers.
 */
class NotEqualToConstraintValidator extends NotEqualToValidator {

  use NumericComparedValueTrait;

}
