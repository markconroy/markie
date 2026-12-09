<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Drupal\field_validation\ComparisonConstraintTrait;
use Symfony\Component\Validator\Constraints\NotIdenticalTo;

/**
 * NotEqualTo constraint.
 */
#[Constraint(
  id: 'NotIdenticalTo',
  label: new TranslatableMarkup('NotIdenticalTo', options: ['context' => 'Validation']),
)]
class NotIdenticalToConstraint extends NotIdenticalTo {

  use ComparisonConstraintTrait;

  /**
   * The default violation message.
   */
  const DEFAULT_MESSAGE = 'This value should not be identical to %compared_value_type %compared_value.';

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return NotIdenticalToConstraintValidator::class;
  }

}
