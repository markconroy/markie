<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Drupal\field_validation\ComparisonConstraintTrait;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;

/**
 * GreaterThanOrEqual constraint.
 */
#[Constraint(
  id: 'GreaterThanOrEqual',
  label: new TranslatableMarkup('GreaterThanOrEqual', options: ['context' => 'Validation']),
)]
class GreaterThanOrEqualConstraint extends GreaterThanOrEqual {

  use ComparisonConstraintTrait;

  /**
   * The default violation message.
   */
  const DEFAULT_MESSAGE = 'This value should be greater than or equal to %compared_value.';

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return GreaterThanOrEqualConstraintValidator::class;
  }

}
