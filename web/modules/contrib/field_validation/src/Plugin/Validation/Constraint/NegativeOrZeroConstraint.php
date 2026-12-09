<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\NegativeOrZero;

/**
 * NegativeOrZero constraint.
 */
#[Constraint(
  id: 'NegativeOrZero',
  label: new TranslatableMarkup('NegativeOrZero', options: ['context' => 'Validation']),
)]
class NegativeOrZeroConstraint extends NegativeOrZero {

}
