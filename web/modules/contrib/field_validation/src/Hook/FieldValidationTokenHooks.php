<?php

declare(strict_types=1);

namespace Drupal\field_validation\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Token hook implementations for the 'current-field' tokens.
 */
class FieldValidationTokenHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_token_info().
   */
  #[Hook('token_info')]
  public function tokenInfo(): array {
    $types['current-field'] = [
      'name' => $this->t("Current field"),
      'description' => $this->t("Tokens related to the current field."),
    ];

    $current_field['entity-type'] = [
      'name' => $this->t("Entity type"),
      'description' => $this->t("The entity type that current field belong."),
    ];
    $current_field['bundle'] = [
      'name' => $this->t("Bundle"),
      'description' => $this->t("The bundle that current field belong."),
    ];
    $current_field['field-name'] = [
      'name' => $this->t("Field name"),
      'description' => $this->t("The name of current field."),
    ];
    $current_field['value'] = [
      'name' => $this->t("Value"),
      'description' => $this->t("The property value of current field."),
    ];

    return [
      'types' => $types,
      'tokens' => [
        'current-field' => $current_field,
      ],
    ];
  }

  /**
   * Implements hook_tokens().
   */
  #[Hook('tokens')]
  public function tokens(string $type, array $tokens, array $data, array $options, BubbleableMetadata $bubbleable_metadata): array {
    $replacements = [];

    if ($type == 'current-field' && !empty($data['current_field'])) {
      $current_field = $data['current_field'];
      foreach ($tokens as $name => $original) {
        switch ($name) {
          case 'entity-type':
            $replacements[$original] = $current_field['entity_type'] ?? $original;
            break;

          case 'bundle':
            $replacements[$original] = $current_field['bundle'] ?? $original;
            break;

          case 'field-name':
            $replacements[$original] = $current_field['field_name'] ?? $original;
            break;

          case 'value':
            $replacements[$original] = $current_field['value'] ?? $original;
            break;
        }
      }
    }

    return $replacements;
  }

}
