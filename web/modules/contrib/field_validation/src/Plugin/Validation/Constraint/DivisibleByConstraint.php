<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Drupal\field_validation\ComparisonConstraintTrait;
use Symfony\Component\Validator\Constraints\DivisibleBy;

/**
 * DivisibleBy constraint.
 */
#[Constraint(
  id: 'DivisibleBy',
  label: new TranslatableMarkup('DivisibleBy', options: ['context' => 'Validation']),
)]
class DivisibleByConstraint extends DivisibleBy {

  use ComparisonConstraintTrait;

  /**
   * The default violation message.
   */
  const DEFAULT_MESSAGE = 'This value should be a multiple of %compared_value.';

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return DivisibleByConstraintValidator::class;
  }

}
