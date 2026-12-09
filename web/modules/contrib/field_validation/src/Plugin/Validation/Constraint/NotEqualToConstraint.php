<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Drupal\field_validation\ComparisonConstraintTrait;
use Symfony\Component\Validator\Constraints\NotEqualTo;

/**
 * NotEqualTo constraint.
 */
#[Constraint(
  id: 'NotEqualTo',
  label: new TranslatableMarkup('NotEqualTo', options: ['context' => 'Validation']),
)]
class NotEqualToConstraint extends NotEqualTo {

  use ComparisonConstraintTrait;

  /**
   * The default violation message.
   */
  const DEFAULT_MESSAGE = 'This value should not be equal to %compared_value.';

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return NotEqualToConstraintValidator::class;
  }

}
