<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Isbn;
use Symfony\Component\Validator\Constraints\IsbnValidator;

/**
 * Isbn constraint.
 */
#[Constraint(
  id: 'Isbn',
  label: new TranslatableMarkup('Isbn', options: ['context' => 'Validation']),
)]
class IsbnConstraint extends Isbn {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return IsbnValidator::class;
  }

}
