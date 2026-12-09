<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\NoSuspiciousCharacters;
use Symfony\Component\Validator\Constraints\NoSuspiciousCharactersValidator;

/**
 * NoSuspiciousCharacters constraint.
 */
#[Constraint(
  id: 'NoSuspiciousCharacters',
  label: new TranslatableMarkup('NoSuspiciousCharacters', options: ['context' => 'Validation']),
)]
class NoSuspiciousCharactersConstraint extends NoSuspiciousCharacters {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return NoSuspiciousCharactersValidator::class;
  }

}
