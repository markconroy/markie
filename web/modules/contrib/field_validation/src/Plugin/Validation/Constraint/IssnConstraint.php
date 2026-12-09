<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Issn;
use Symfony\Component\Validator\Constraints\IssnValidator;

/**
 * Issn constraint.
 */
#[Constraint(
  id: 'Issn',
  label: new TranslatableMarkup('Issn', options: ['context' => 'Validation']),
)]
class IssnConstraint extends Issn {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return IssnValidator::class;
  }

}
