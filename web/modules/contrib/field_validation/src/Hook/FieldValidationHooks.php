<?php

declare(strict_types=1);

namespace Drupal\field_validation\Hook;

use Drupal\Component\Plugin\Exception\PluginNotFoundException;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\field_validation\ConstraintFieldValidationRuleBase;
use Drupal\field_validation\FieldValidationRuleSetInterface;

/**
 * Entity field hook implementations for field_validation.
 */
class FieldValidationHooks {

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * Implements hook_entity_bundle_field_info_alter().
   */
  #[Hook('entity_bundle_field_info_alter')]
  public function entityBundleFieldInfoAlter(array &$fields, EntityTypeInterface $entity_type, string $bundle): void {
    $ruleset_name = $entity_type->id() . '_' . $bundle;
    $ruleset = $this->entityTypeManager->getStorage('field_validation_rule_set')->load($ruleset_name);
    if (!$ruleset || !($rules = $this->getRules($ruleset))) {
      return;
    }

    foreach ($rules as $field_validation_rule) {
      $field_name = $field_validation_rule->getFieldName();
      if (!isset($fields[$field_name])) {
        continue;
      }
      $is_constraint_rule = ($field_validation_rule instanceof ConstraintFieldValidationRuleBase);
      $validate_mode = $field_validation_rule->getConfiguration()['data']['validate_mode'] ?? "default";
      if ($is_constraint_rule && $validate_mode == "direct") {
        $constraint_name = $field_validation_rule->getConstraintName();
        $constraint_options = $field_validation_rule->getConstraintOptions();
        if ($field_constraint_name = $field_validation_rule->getDirectFieldConstraintName()) {
          $fields[$field_name]->addConstraint($field_constraint_name, $constraint_options);
        }
        elseif ($field_validation_rule->isPropertyConstraint()) {
          $property = $field_validation_rule->getColumn() ?? "value";
          $fields[$field_name]->addPropertyConstraints($property, [$constraint_name => $constraint_options]);
        }
        else {
          $fields[$field_name]->addConstraint($constraint_name, $constraint_options);
        }
      }
      else {
        $fields[$field_name]->addConstraint('FieldValidationConstraint', [
          'ruleset_name' => $ruleset_name,
          'rule_uuid' => '',
        ]);
      }
    }
  }

  /**
   * Implements hook_entity_base_field_info_alter().
   */
  #[Hook('entity_base_field_info_alter')]
  public function entityBaseFieldInfoAlter(array &$fields, EntityTypeInterface $entity_type): void {
    $rulesets = $this->entityTypeManager->getStorage('field_validation_rule_set')->loadByProperties(['entity_type' => $entity_type->id()]);
    foreach ($rulesets as $ruleset_name => $ruleset) {
      foreach ($this->getRules($ruleset) as $field_validation_rule) {
        $field_name = $field_validation_rule->getFieldName();
        if (isset($fields[$field_name])) {
          $fields[$field_name]->addConstraint('FieldValidationConstraint', [
            'ruleset_name' => $ruleset_name,
            'rule_uuid' => '',
          ]);
        }
      }
    }
  }

  /**
   * Returns the rules of a rule set, or none if a rule plugin is missing.
   *
   * These hooks run whenever field definitions are built, which is on almost
   * every request. A rule set that points at a rule plugin that no longer
   * exists, for example an 8.x-1.x rule while field_validation_legacy is not
   * installed, must not take the whole site down. The rule set is skipped and
   * the problem is logged and shown on the status report instead.
   *
   * @param \Drupal\field_validation\FieldValidationRuleSetInterface $ruleset
   *   The rule set.
   *
   * @return \Drupal\field_validation\FieldValidationRuleInterface[]
   *   The rules, or an empty array.
   */
  protected function getRules(FieldValidationRuleSetInterface $ruleset): array {
    try {
      // Instantiate every rule here: the collection is lazy, so a missing
      // plugin would otherwise only throw later, while iterating.
      return iterator_to_array($ruleset->getFieldValidationRules());
    }
    catch (PluginNotFoundException $e) {
      $this->loggerFactory->get('field_validation')->error('Field validation rule set %rule_set is skipped, so its fields are not validated: @message', [
        '%rule_set' => $ruleset->id(),
        // Drop the list of every valid plugin ID from the message.
        '@message' => strstr($e->getMessage(), ' Valid plugin IDs', TRUE) ?: $e->getMessage(),
      ]);
      return [];
    }
  }

}
