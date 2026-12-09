<?php

declare(strict_types=1);

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraints\DivisibleByValidator;

/**
 * Validates the DivisibleBy constraint, comparing numbers as numbers.
 */
class DivisibleByConstraintValidator extends DivisibleByValidator {

  use NumericComparedValueTrait;

}
