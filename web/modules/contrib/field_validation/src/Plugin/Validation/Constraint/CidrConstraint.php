<?php

namespace Drupal\field_validation\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Attribute\HasNamedArguments;
use Symfony\Component\Validator\Constraints\Cidr;
use Symfony\Component\Validator\Constraints\CidrValidator;

/**
 * Cidr constraint.
 */
#[Constraint(
  id: 'Cidr',
  label: new TranslatableMarkup('Cidr', options: ['context' => 'Validation']),
)]
class CidrConstraint extends Cidr {

  /**
   * Constructs a CidrConstraint.
   *
   * Drupal 11.3 and later pass the options as named arguments, older versions
   * pass them as an array in $options.
   *
   * @param array|null $options
   *   The options as an array, as passed by Drupal versions before 11.3.
   * @param string|null $version
   *   The IP version: "4", "6" or "all".
   * @param int|null $netmaskMin
   *   The minimum netmask.
   * @param int|null $netmaskMax
   *   The maximum netmask.
   * @param string|null $message
   *   The violation message for an invalid CIDR notation.
   * @param array|null $groups
   *   The validation groups.
   * @param mixed $payload
   *   Domain-specific data attached to the constraint.
   * @param callable|null $normalizer
   *   The normalizer of the value.
   * @param string|null $netmaskRangeViolationMessage
   *   The violation message for a netmask out of range.
   */
  #[HasNamedArguments]
  public function __construct(
    ?array $options = NULL,
    ?string $version = NULL,
    ?int $netmaskMin = NULL,
    ?int $netmaskMax = NULL,
    ?string $message = NULL,
    ?array $groups = NULL,
    mixed $payload = NULL,
    ?callable $normalizer = NULL,
    ?string $netmaskRangeViolationMessage = NULL,
  ) {
    if (is_array($options)) {
      $version ??= $options['version'] ?? NULL;
      $netmaskMin ??= $options['netmaskMin'] ?? NULL;
      $netmaskMax ??= $options['netmaskMax'] ?? NULL;
      $message ??= $options['message'] ?? NULL;
      $groups ??= $options['groups'] ?? NULL;
      $payload ??= $options['payload'] ?? NULL;
      $normalizer ??= $options['normalizer'] ?? NULL;
      $netmaskRangeViolationMessage ??= $options['netmaskRangeViolationMessage'] ?? NULL;
    }
    // The property is not redeclared with this default, because its type
    // differs between the supported Symfony versions.
    $this->netmaskRangeViolationMessage = $netmaskRangeViolationMessage ?? 'The value of the netmask should be between %min and %max.';

    parent::__construct(NULL, $version, $netmaskMin, $netmaskMax, $message, $groups, $payload, $normalizer);
  }

  /**
   * {@inheritdoc}
   */
  public function validatedBy(): string {
    return CidrValidator::class;
  }

}
