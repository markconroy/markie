<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Drupal\field_validation\ComparisonConstraintTrait;
use Symfony\Component\Validator\Constraints\EqualTo;

/**
 * NotEqualTo constraint.
 */
#[Constraint(
  id: 'EqualTo',
  label: new TranslatableMarkup('EqualTo', options: ['context' => 'Validation']),
)]
class EqualToConstraint extends EqualTo {

  use ComparisonConstraintTrait;

  /**
   * The default violation message.
   */
  const DEFAULT_MESSAGE = 'This value should be equal to %compared_value.';

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return EqualToConstraintValidator::class;
  }

}
