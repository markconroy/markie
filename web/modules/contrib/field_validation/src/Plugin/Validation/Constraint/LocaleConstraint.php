<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Locale;
use Symfony\Component\Validator\Constraints\LocaleValidator;

/**
 * Locale constraint.
 */
#[Constraint(
  id: 'Locale',
  label: new TranslatableMarkup('Locale', options: ['context' => 'Validation']),
)]
class LocaleConstraint extends Locale {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return LocaleValidator::class;
  }

}
