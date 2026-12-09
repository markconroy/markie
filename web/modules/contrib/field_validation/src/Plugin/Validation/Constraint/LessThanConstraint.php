<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Drupal\field_validation\ComparisonConstraintTrait;
use Symfony\Component\Validator\Constraints\LessThan;

/**
 * LessThan constraint.
 */
#[Constraint(
  id: 'LessThan',
  label: new TranslatableMarkup('LessThan', options: ['context' => 'Validation']),
)]
class LessThanConstraint extends LessThan {

  use ComparisonConstraintTrait;

  /**
   * The default violation message.
   */
  const DEFAULT_MESSAGE = 'This value should be less than %compared_value.';

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return LessThanConstraintValidator::class;
  }

}
