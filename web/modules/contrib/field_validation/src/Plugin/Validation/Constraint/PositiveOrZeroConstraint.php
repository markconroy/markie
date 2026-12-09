<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

/**
 * PositiveOrZero constraint.
 */
#[Constraint(
  id: 'PositiveOrZero',
  label: new TranslatableMarkup('PositiveOrZero', options: ['context' => 'Validation']),
)]
class PositiveOrZeroConstraint extends PositiveOrZero {

}
