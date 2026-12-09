<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Json;
use Symfony\Component\Validator\Constraints\JsonValidator;

/**
 * Json constraint.
 */
#[Constraint(
  id: 'Json',
  label: new TranslatableMarkup('Json', options: ['context' => 'Validation']),
)]
class JsonConstraint extends Json {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return JsonValidator::class;
  }

}
