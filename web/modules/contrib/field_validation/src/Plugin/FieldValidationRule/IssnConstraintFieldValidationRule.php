<?php

namespace Drupal\field_validation\Plugin\FieldValidationRule;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\field_validation\Attribute\FieldValidationRule;
use Drupal\field_validation\ConstraintFieldValidationRuleBase;

/**
 * Provides funcationality for IssnConstraintFieldValidationRule.
 */
#[FieldValidationRule(
  id: 'issn_constraint_rule',
  label: new TranslatableMarkup('Issn constraint'),
  description: new TranslatableMarkup('Issn constraint.'),
)]
class IssnConstraintFieldValidationRule extends ConstraintFieldValidationRuleBase {

  /**
   * {@inheritdoc}
   */
  public function getConstraintName(): string {
    return "Issn";
  }

  /**
   * {@inheritdoc}
   */
  public function isPropertyConstraint(): bool {
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'caseSensitive' => FALSE,
      'requireHyphen' => FALSE,
      'message' => NULL,
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    $form = parent::buildConfigurationForm($form, $form_state);

    // Copied from core.
    $message = 'This value is not a valid ISSN.';

    $form['caseSensitive'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Case Sensitive'),
      '#default_value' => $this->configuration['caseSensitive'],
    ];

    $form['requireHyphen'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Require Hyphen'),
      '#default_value' => $this->configuration['requireHyphen'],
    ];

    $form['message'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Message'),
      '#default_value' => $this->configuration['message'] ?? $message,
      '#maxlength' => 255,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);

    $this->configuration['caseSensitive'] = $form_state->getValue('caseSensitive');
    $this->configuration['requireHyphen'] = $form_state->getValue('requireHyphen');
    $this->configuration['message'] = $form_state->getValue('message');
  }

}
