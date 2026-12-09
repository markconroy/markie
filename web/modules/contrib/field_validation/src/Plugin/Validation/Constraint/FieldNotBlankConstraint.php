<?php

declare(strict_types=1);

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * NotBlank constraint for a whole field, so it also sees an empty field.
 *
 * Core does not validate the properties of an empty field item, so a NotBlank
 * property constraint never runs for an empty value.
 */
#[Constraint(
  id: 'FieldValidationFieldNotBlank',
  label: new TranslatableMarkup('Field not blank', options: ['context' => 'Validation']),
)]
class FieldNotBlankConstraint extends NotBlank {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return FieldNotBlankConstraintValidator::class;
  }

}
