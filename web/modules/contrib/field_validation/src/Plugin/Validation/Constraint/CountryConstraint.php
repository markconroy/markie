<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraints\Country;
use Symfony\Component\Validator\Constraints\CountryValidator;

/**
 * Country constraint.
 */
#[Constraint(
  id: 'SymfonyCountry',
  label: new TranslatableMarkup('Country', options: ['context' => 'Validation']),
)]
class CountryConstraint extends Country {

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return CountryValidator::class;
  }

}
