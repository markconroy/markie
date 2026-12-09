<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Hostname;
use Symfony\Component\Validator\Constraints\HostnameValidator;

/**
 * Hostname constraint.
 */
#[Constraint(
  id: 'Hostname',
  label: new TranslatableMarkup('Hostname', options: ['context' => 'Validation']),
)]
class HostnameConstraint extends Hostname {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return HostnameValidator::class;
  }

}
