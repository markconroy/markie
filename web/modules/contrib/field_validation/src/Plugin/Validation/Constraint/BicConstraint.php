<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Bic;
use Symfony\Component\Validator\Constraints\BicValidator;

/**
 * Bic constraint.
 */
#[Constraint(
  id: 'Bic',
  label: new TranslatableMarkup('Bic', options: ['context' => 'Validation']),
)]
class BicConstraint extends Bic {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return BicValidator::class;
  }

}
