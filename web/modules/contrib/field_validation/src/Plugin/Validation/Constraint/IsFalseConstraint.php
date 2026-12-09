<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\IsFalse;
use Symfony\Component\Validator\Constraints\IsFalseValidator;

/**
 * False constraint.
 */
#[Constraint(
  id: 'False',
  label: new TranslatableMarkup('False', options: ['context' => 'Validation']),
)]
class IsFalseConstraint extends IsFalse {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return IsFalseValidator::class;
  }

}
