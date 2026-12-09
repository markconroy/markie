<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Isin;

/**
 * Isin constraint.
 */
#[Constraint(
  id: 'Isin',
  label: new TranslatableMarkup('Isin', options: ['context' => 'Validation']),
)]
class IsinConstraint extends Isin {

}
