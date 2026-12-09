<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Date;
use Symfony\Component\Validator\Constraints\DateValidator;

/**
 * Date constraint.
 */
#[Constraint(
  id: 'Date',
  label: new TranslatableMarkup('Date', options: ['context' => 'Validation']),
)]
class DateConstraint extends Date {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return DateValidator::class;
  }

}
