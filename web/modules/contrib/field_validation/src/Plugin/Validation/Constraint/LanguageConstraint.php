<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Language;
use Symfony\Component\Validator\Constraints\LanguageValidator;

/**
 * Language constraint.
 */
#[Constraint(
  id: 'Language',
  label: new TranslatableMarkup('Language', options: ['context' => 'Validation']),
)]
class LanguageConstraint extends Language {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return LanguageValidator::class;
  }

}
