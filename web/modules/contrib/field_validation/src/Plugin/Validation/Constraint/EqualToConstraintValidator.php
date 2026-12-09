<?php

declare(strict_types=1);

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraints\EqualToValidator;

/**
 * Validates the EqualTo constraint, comparing numbers as numbers.
 */
class EqualToConstraintValidator extends EqualToValidator {

  use NumericComparedValueTrait;

}
