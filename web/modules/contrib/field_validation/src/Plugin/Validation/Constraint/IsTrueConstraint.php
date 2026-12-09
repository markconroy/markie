<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\IsTrueValidator;

/**
 * True constraint.
 */
#[Constraint(
  id: 'True',
  label: new TranslatableMarkup('True', options: ['context' => 'Validation']),
)]
class IsTrueConstraint extends IsTrue {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return IsTrueValidator::class;
  }

}
