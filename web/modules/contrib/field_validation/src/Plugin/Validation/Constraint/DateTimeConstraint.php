<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\DateTime;
use Symfony\Component\Validator\Constraints\DateTimeValidator;

/**
 * DateTime constraint.
 */
#[Constraint(
  id: 'DateTime',
  label: new TranslatableMarkup('DateTime', options: ['context' => 'Validation']),
)]
class DateTimeConstraint extends DateTime {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return DateTimeValidator::class;
  }

}
