<?php

declare(strict_types=1);

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraints\NotIdenticalToValidator;

/**
 * Validates the NotIdenticalTo constraint, comparing numbers as numbers.
 */
class NotIdenticalToConstraintValidator extends NotIdenticalToValidator {

  use NumericComparedValueTrait;

}
