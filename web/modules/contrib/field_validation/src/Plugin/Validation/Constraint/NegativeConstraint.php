<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Negative;

/**
 * Negative constraint.
 */
#[Constraint(
  id: 'Negative',
  label: new TranslatableMarkup('Negative', options: ['context' => 'Validation']),
)]
class NegativeConstraint extends Negative {

}
