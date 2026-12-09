<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Drupal\field_validation\ComparisonConstraintTrait;
use Symfony\Component\Validator\Constraints\IdenticalTo;

/**
 * IdenticalTo constraint.
 */
#[Constraint(
  id: 'FieldValidationIdenticalTo',
  label: new TranslatableMarkup('IdenticalTo', options: ['context' => 'Validation']),
)]
class IdenticalToConstraint extends IdenticalTo {

  use ComparisonConstraintTrait;

  /**
   * The default violation message.
   */
  const DEFAULT_MESSAGE = 'This value should be identical to %compared_value_type %compared_value.';

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return IdenticalToConstraintValidator::class;
  }

}
