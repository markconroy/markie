<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Positive;

/**
 * Positive constraint.
 */
#[Constraint(
  id: 'Positive',
  label: new TranslatableMarkup('Positive', options: ['context' => 'Validation']),
)]
class PositiveConstraint extends Positive {

}
