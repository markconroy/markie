<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Currency;
use Symfony\Component\Validator\Constraints\CurrencyValidator;

/**
 * Currency constraint.
 */
#[Constraint(
  id: 'SymfonyCurrency',
  label: new TranslatableMarkup('Currency', options: ['context' => 'Validation']),
)]
class CurrencyConstraint extends Currency {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return CurrencyValidator::class;
  }

}
