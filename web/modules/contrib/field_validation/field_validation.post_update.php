<?php

/**
 * @file
 * Post update functions for the Field Validation module.
 */

declare(strict_types=1);

use Drupal\Core\Config\Entity\ConfigEntityUpdater;
use Drupal\field_validation\FieldValidationRuleSetInterface;

/**
 * Swap the Range rule min and max messages saved with the wrong defaults.
 */
function field_validation_post_update_range_rule_messages(?array &$sandbox = NULL): void {
  // The Range rule form used to prefill each message with the other one.
  $fixes = [
    'minMessage' => ['This value should be %limit or less.', 'This value should be %limit or more.'],
    'maxMessage' => ['This value should be %limit or more.', 'This value should be %limit or less.'],
  ];
  \Drupal::classResolver(ConfigEntityUpdater::class)->update($sandbox, 'field_validation_rule_set', function (FieldValidationRuleSetInterface $rule_set) use ($fixes): bool {
    $rules = $rule_set->get('field_validation_rules') ?? [];
    $changed = FALSE;
    foreach ($rules as &$rule) {
      if (($rule['id'] ?? '') !== 'range_constraint_rule') {
        continue;
      }
      foreach ($fixes as $key => [$wrong, $right]) {
        if (($rule['data'][$key] ?? NULL) === $wrong) {
          $rule['data'][$key] = $right;
          $changed = TRUE;
        }
      }
    }
    unset($rule);
    if ($changed) {
      $rule_set->set('field_validation_rules', $rules);
    }
    return $changed;
  });
}
