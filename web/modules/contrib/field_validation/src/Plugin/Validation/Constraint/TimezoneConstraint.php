<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Timezone;
use Symfony\Component\Validator\Constraints\TimezoneValidator;

/**
 * Timezone constraint.
 */
#[Constraint(
  id: 'Timezone',
  label: new TranslatableMarkup('Timezone', options: ['context' => 'Validation']),
)]
class TimezoneConstraint extends Timezone {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return TimezoneValidator::class;
  }

}
