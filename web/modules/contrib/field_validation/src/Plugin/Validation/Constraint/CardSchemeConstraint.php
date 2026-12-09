<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\CardScheme;
use Symfony\Component\Validator\Constraints\CardSchemeValidator;

/**
 * CardScheme constraint.
 */
#[Constraint(
  id: 'CardScheme',
  label: new TranslatableMarkup('CardScheme', options: ['context' => 'Validation']),
)]
class CardSchemeConstraint extends CardScheme {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return CardSchemeValidator::class;
  }

}
