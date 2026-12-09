<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Drupal\field_validation\ComparisonConstraintTrait;
use Symfony\Component\Validator\Constraints\GreaterThan;

/**
 * GreaterThan constraint.
 */
#[Constraint(
  id: 'GreaterThan',
  label: new TranslatableMarkup('GreaterThan', options: ['context' => 'Validation']),
)]
class GreaterThanConstraint extends GreaterThan {

  use ComparisonConstraintTrait;

  /**
   * The default violation message.
   */
  const DEFAULT_MESSAGE = 'This value should be greater than %compared_value.';

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return GreaterThanConstraintValidator::class;
  }

}
