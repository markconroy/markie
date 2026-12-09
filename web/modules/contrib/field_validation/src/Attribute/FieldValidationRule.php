<?php

declare(strict_types=1);

namespace Drupal\field_validation\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines a FieldValidationRule attribute object.
 *
 * Plugin Namespace: Plugin\FieldValidationRule.
 *
 * @see \Drupal\field_validation\FieldValidationRuleInterface
 * @see \Drupal\field_validation\FieldValidationRuleBase
 * @see \Drupal\field_validation\FieldValidationRuleManager
 * @see plugin_api
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class FieldValidationRule extends Plugin {

  /**
   * Constructs a FieldValidationRule attribute.
   *
   * @param string $id
   *   The plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   The human-readable name of the field validation rule.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|null $description
   *   (optional) A brief description of the field validation rule.
   * @param class-string|null $deriver
   *   (optional) The deriver class.
   */
  public function __construct(
    public readonly string $id,
    public readonly TranslatableMarkup $label,
    public readonly ?TranslatableMarkup $description = NULL,
    public readonly ?string $deriver = NULL,
  ) {}

}
