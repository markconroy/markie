<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Time;
use Symfony\Component\Validator\Constraints\TimeValidator;

/**
 * Time constraint.
 */
#[Constraint(
  id: 'Time',
  label: new TranslatableMarkup('Time', options: ['context' => 'Validation']),
)]
class TimeConstraint extends Time {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return TimeValidator::class;
  }

}
