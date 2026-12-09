<?php

declare(strict_types=1);

namespace Drupal\field_validation;

use Drupal\Component\Plugin\PluginManagerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Finds rule sets that use rule plugins which are not available.
 *
 * Reads the raw rule set configuration instead of loading the config
 * entities, because building a rule set's plugin collection throws as soon
 * as one of its rule plugins is missing.
 */
final class RuleSetPluginChecker {

  /**
   * The rule plugin IDs provided by the field_validation_legacy submodule.
   *
   * These are the 8.x-1.x rule plugins. The list is kept here because their
   * definitions cannot be discovered while the submodule is not installed,
   * which is exactly when they are needed: the upgrade from 8.x-1.x.
   */
  public const LEGACY_PLUGIN_IDS = [
    'blocklist_field_validation_rule',
    'date_range_field_validation_rule',
    'email_field_validation_rule',
    'equal_values_field_validation_rule',
    'integer_field_validation_rule',
    'ip_field_validation_rule',
    'item_count_field_validation_rule',
    'length_field_validation_rule',
    'match_field_field_validation_rule',
    'must_be_empty_field_validation_rule',
    'numeric_field_validation_rule',
    'one_of_several_validation_rule',
    'pattern_field_validation_rule',
    'phone_field_validation_rule',
    'plain_text_field_validation_rule',
    'regex_field_validation_rule',
    'specific_value_field_validation_rule',
    'unique_field_validation_rule',
    'url_field_validation_rule',
    'words_field_validation_rule',
  ];

  /**
   * The configuration name prefix of rule sets.
   */
  private const PREFIX = 'field_validation.rule_set.';

  /**
   * Returns the rule plugin IDs used by each rule set.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   *
   * @return array<string, string[]>
   *   Unique rule plugin IDs, keyed by rule set name.
   */
  public static function getUsedPluginIds(ConfigFactoryInterface $config_factory): array {
    $used = [];
    foreach ($config_factory->listAll(self::PREFIX) as $config_name) {
      $rules = $config_factory->get($config_name)->get('field_validation_rules') ?? [];
      $ids = array_map(static fn ($rule): string => (string) ($rule['id'] ?? ''), $rules);
      $used[substr($config_name, strlen(self::PREFIX))] = array_values(array_unique(array_filter($ids)));
    }
    return $used;
  }

  /**
   * Returns the rule sets that use rule plugins which do not exist.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\Component\Plugin\PluginManagerInterface $rule_manager
   *   The field validation rule plugin manager.
   *
   * @return array<string, string[]>
   *   The missing rule plugin IDs, keyed by rule set name.
   */
  public static function findMissingPlugins(ConfigFactoryInterface $config_factory, PluginManagerInterface $rule_manager): array {
    $missing = [];
    foreach (self::getUsedPluginIds($config_factory) as $rule_set => $ids) {
      $ids = array_values(array_filter($ids, static fn (string $id): bool => !$rule_manager->hasDefinition($id)));
      if ($ids) {
        $missing[$rule_set] = $ids;
      }
    }
    return $missing;
  }

  /**
   * Returns the rule sets that use rule plugins from field_validation_legacy.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   *
   * @return string[]
   *   The rule set names.
   */
  public static function findRuleSetsUsingLegacyPlugins(ConfigFactoryInterface $config_factory): array {
    $rule_sets = [];
    foreach (self::getUsedPluginIds($config_factory) as $rule_set => $ids) {
      if (array_intersect($ids, self::LEGACY_PLUGIN_IDS)) {
        $rule_sets[] = $rule_set;
      }
    }
    return $rule_sets;
  }

}
