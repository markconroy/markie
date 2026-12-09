<?php

declare(strict_types=1);

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraints\IdenticalToValidator;

/**
 * Validates the IdenticalTo constraint, comparing numbers as numbers.
 */
class IdenticalToConstraintValidator extends IdenticalToValidator {

  use NumericComparedValueTrait;

}
