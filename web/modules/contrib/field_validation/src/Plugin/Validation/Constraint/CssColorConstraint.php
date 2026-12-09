<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\CssColor;
use Symfony\Component\Validator\Constraints\CssColorValidator;

/**
 * CssColor constraint.
 */
#[Constraint(
  id: 'CssColor',
  label: new TranslatableMarkup('CssColor', options: ['context' => 'Validation']),
)]
class CssColorConstraint extends CssColor {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return CssColorValidator::class;
  }

}
