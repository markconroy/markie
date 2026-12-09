<?php

namespace Drupal\field_validation\Plugin\FieldValidationRule;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\field_validation\Attribute\FieldValidationRule;
use Drupal\field_validation\ConstraintFieldValidationRuleBase;

/**
 * Provides funcationality for EmailFieldValidationRule.
 */
#[FieldValidationRule(
  id: 'range_constraint_rule',
  label: new TranslatableMarkup('Range constraint'),
  description: new TranslatableMarkup('Range constraint.'),
)]
class RangeConstraintFieldValidationRule extends ConstraintFieldValidationRuleBase {

  /**
   * {@inheritdoc}
   */
  public function getConstraintName(): string {
    return "Range";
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
      'min' => NULL,
      'max' => NULL,
      'maxMessage' => NULL,
      'minMessage' => NULL,
      'invalidMessage' => NULL,
      'notInRangeMessage' => NULL,
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    $form = parent::buildConfigurationForm($form, $form_state);

    // Copied from core.
    $minMessage = 'This value should be %limit or more.';
    $maxMessage = 'This value should be %limit or less.';
    $invalidMessage = 'This value should be a valid number.';
    $notInRangeMessage = 'This value should be between %min and %max.';

    $form['min'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Min'),
      '#description' => $this->t('At least one of Min or Max is required.'),
      '#default_value' => $this->configuration['min'],
    ];
    $form['max'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Max'),
      '#description' => $this->t('At least one of Min or Max is required.'),
      '#default_value' => $this->configuration['max'],
    ];
    // When both Min and Max are set, only the "Not In Range Message" is used.
    $both_limits_set = [
      ':input[name="data[min]"]' => ['filled' => TRUE],
      ':input[name="data[max]"]' => ['filled' => TRUE],
    ];
    $form['maxMessage'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Max Message'),
      '#description' => $this->t('Used when only Max is set.'),
      '#default_value' => $this->configuration['maxMessage'] ?? $maxMessage,
      '#maxlength' => 255,
      '#states' => ['invisible' => $both_limits_set],
    ];
    $form['minMessage'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Min Message'),
      '#description' => $this->t('Used when only Min is set.'),
      '#default_value' => $this->configuration['minMessage'] ?? $minMessage,
      '#maxlength' => 255,
      '#states' => ['invisible' => $both_limits_set],
    ];
    $form['invalidMessage'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Invalid Message'),
      '#default_value' => $this->configuration['invalidMessage'] ?? $invalidMessage,
      '#maxlength' => 255,
    ];
    $form['notInRangeMessage'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Not In Range Message'),
      '#default_value' => $this->configuration['notInRangeMessage'] ?? $notInRangeMessage,
      '#maxlength' => 255,
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function getConstraintOptions(): array {
    $options = parent::getConstraintOptions();
    // Symfony's Range constraint refuses minMessage and maxMessage when both
    // limits are set; notInRangeMessage is used instead.
    if (isset($options['min'], $options['max'])) {
      unset($options['minMessage'], $options['maxMessage']);
    }
    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::validateConfigurationForm($form, $form_state);

    if ($form_state->getValue('min') === '' && $form_state->getValue('max') === '') {
      $form_state->setErrorByName('min', $this->t('Either Min or Max must be given for the Range constraint.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);

    $this->configuration['min'] = $form_state->getValue('min');
    $this->configuration['max'] = $form_state->getValue('max');
    $this->configuration['maxMessage'] = $form_state->getValue('maxMessage');
    $this->configuration['minMessage'] = $form_state->getValue('minMessage');
    $this->configuration['invalidMessage'] = $form_state->getValue('invalidMessage');
    $this->configuration['notInRangeMessage'] = $form_state->getValue('notInRangeMessage');
  }

}
