<?php

declare(strict_types=1);

namespace Drupal\field_validation\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\Requirement\RequirementSeverity;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\field_validation\FieldValidationRuleManager;
use Drupal\field_validation\RuleSetPluginChecker;

/**
 * Requirements for field_validation.
 */
class FieldValidationRequirements {

  use StringTranslationTrait;

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected FieldValidationRuleManager $ruleManager,
  ) {}

  /**
   * Implements hook_runtime_requirements().
   *
   * Reports rule sets whose rules use a plugin that does not exist. Those
   * rule sets are skipped, so their fields are not validated.
   */
  #[Hook('runtime_requirements')]
  public function runtime(): array {
    $missing = RuleSetPluginChecker::findMissingPlugins($this->configFactory, $this->ruleManager);
    if (!$missing) {
      return [];
    }

    $items = [];
    foreach ($missing as $rule_set => $plugin_ids) {
      $items[] = $rule_set . ' (' . implode(', ', $plugin_ids) . ')';
    }
    if (array_intersect(array_merge(...array_values($missing)), RuleSetPluginChecker::LEGACY_PLUGIN_IDS)) {
      $fix = $this->t('Rules from 8.x-1.x need the Field Validation legacy module: enable it.');
    }
    else {
      $fix = $this->t('Enable the module that provides these rules, or delete the rule set and create it again.');
    }
    $description = $this->t('These rule sets use rules that no longer exist, so their fields are not validated: @items. @fix', [
      '@items' => implode('; ', $items),
      '@fix' => $fix,
    ]);

    return [
      'field_validation_missing_rules' => [
        'title' => $this->t('Field Validation'),
        'value' => $this->t('Rule sets with missing rules'),
        'description' => $description,
        // RequirementSeverity was added in Drupal 11.2. Older versions use the
        // REQUIREMENT_ERROR constant, which is 2.
        'severity' => class_exists(RequirementSeverity::class) ? RequirementSeverity::Error : 2,
      ],
    ];
  }

}
