<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Ulid;
use Symfony\Component\Validator\Constraints\UlidValidator;

/**
 * Ulid constraint.
 */
#[Constraint(
  id: 'Ulid',
  label: new TranslatableMarkup('Ulid', options: ['context' => 'Validation']),
)]
class UlidConstraint extends Ulid {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return UlidValidator::class;
  }

}
