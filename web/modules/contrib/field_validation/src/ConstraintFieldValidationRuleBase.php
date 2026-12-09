<?php

namespace Drupal\field_validation;

use Drupal\Core\Form\FormStateInterface;

/**
 * Provides a base class for Constraint FieldValidationRuleBase.
 *
 * @see plugin_api
 */
abstract class ConstraintFieldValidationRuleBase extends ConfigurableFieldValidationRuleBase {

  /**
   * {@inheritdoc}
   *
   * @return array
   *   The default plugin configuration.
   */
  public function defaultConfiguration() {
    return [
      'validate_mode' => "default",
    ];
  }

  /**
   * {@inheritdoc}
   *
   * @return array
   *   The configuration form structure.
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $validateModes = [
      'default' => "Default",
      'direct' => "Direct",
    ];
    $form['validate_mode'] = [
      '#type' => 'select',
      '#title' => $this->t('Validate mode'),
      '#description' => $this->t('Default: Delegate it to field validation; Direct: Append the constraint to field directly, it will bypass the condition check.'),
      '#options' => $validateModes,
      '#default_value' => $this->configuration['validate_mode'] ?? "default",
      '#required' => TRUE,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);

    $this->configuration['validate_mode'] = $form_state->getValue('validate_mode');
  }

  /**
   * Get the constraint options.
   *
   * @return array
   *   The constraint options.
   */
  public function getConstraintOptions(): array {
    $constraintOptions = $this->configuration;
    unset($constraintOptions['validate_mode']);
    // Only drop options that were never set (NULL) or left as an empty
    // string. A plain array_filter() would also strip explicit boolean
    // FALSE values (e.g. the Regex rule's "match" option), silently
    // discarding a deliberate configuration choice.
    $constraintOptions = array_filter(
      $constraintOptions,
      function ($value) {
        return $value !== NULL && $value !== '';
      }
    );
    return $constraintOptions;
  }

  /**
   * Get the constraint options which replaced with token.
   *
   * @return array
   *   The constraint options with tokens replaced.
   */
  public function getReplacedConstraintOptions(array $params): array {
    $constraintOptions = $this->getConstraintOptions();

    return $constraintOptions;
  }

  /**
   * {@inheritdoc}
   */
  public function addFieldValidationRule(FieldValidationRuleSetInterface $field_validation_rule_set) {

    return TRUE;
  }

  /**
   * Get the constraint name.
   *
   * @return string
   *   The constraint name.
   */
  abstract public function getConstraintName(): string;

  /**
   * Gets the field level constraint to use in "direct" mode, if any.
   *
   * Core does not validate the properties of an empty field item, so a
   * property constraint that checks for an empty value never runs in "direct"
   * mode. Such rules return a field level constraint here instead.
   *
   * @return string|null
   *   The constraint plugin ID, or NULL to use getConstraintName().
   */
  public function getDirectFieldConstraintName(): ?string {
    return NULL;
  }

  /**
   * Check if it is a property constraint.
   *
   * @return bool
   *   TRUE if it is a property constraint, FALSE otherwise.
   */
  abstract public function isPropertyConstraint(): bool;

}
