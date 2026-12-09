<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Ip;
use Symfony\Component\Validator\Constraints\IpValidator;

/**
 * Ip constraint.
 */
#[Constraint(
  id: 'Ip',
  label: new TranslatableMarkup('Ip', options: ['context' => 'Validation']),
)]
class IpConstraint extends Ip {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return IpValidator::class;
  }

}
