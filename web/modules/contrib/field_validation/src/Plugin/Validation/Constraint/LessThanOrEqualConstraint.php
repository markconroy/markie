<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Drupal\field_validation\ComparisonConstraintTrait;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;

/**
 * LessThanOrEqual constraint.
 */
#[Constraint(
  id: 'LessThanOrEqual',
  label: new TranslatableMarkup('LessThanOrEqual', options: ['context' => 'Validation']),
)]
class LessThanOrEqualConstraint extends LessThanOrEqual {

  use ComparisonConstraintTrait;

  /**
   * The default violation message.
   */
  const DEFAULT_MESSAGE = 'This value should be less than or equal to %compared_value.';

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return LessThanOrEqualConstraintValidator::class;
  }

}
