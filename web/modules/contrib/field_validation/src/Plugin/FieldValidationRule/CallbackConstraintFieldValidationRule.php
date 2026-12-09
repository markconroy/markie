<?php

namespace Drupal\field_validation\Plugin\FieldValidationRule;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\field_validation\Attribute\FieldValidationRule;
use Drupal\field_validation\ConstraintFieldValidationRuleBase;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Provides funcationality for CallbackConstraintFieldValidationRule.
 */
#[FieldValidationRule(
  id: 'callback_constraint_rule',
  label: new TranslatableMarkup('Callback constraint'),
  description: new TranslatableMarkup('Callback constraint.'),
)]
class CallbackConstraintFieldValidationRule extends ConstraintFieldValidationRuleBase {

  /**
   * {@inheritdoc}
   */
  public function getConstraintName(): string {
    return "Callback";
  }

  /**
   * {@inheritdoc}
   */
  public function isPropertyConstraint(): bool {
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'value' => NULL,
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    $form = parent::buildConfigurationForm($form, $form_state);

    $form['value'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Callback'),
      '#description' => $this->t('A static callable in the form "Class::method". This will be invoked directly, so only enter callbacks you trust; anyone who can edit this rule effectively gains the ability to execute the referenced PHP code.'),
      '#default_value' => $this->configuration['value'],
      '#required' => TRUE,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::validateConfigurationForm($form, $form_state);

    $value = (string) $form_state->getValue('value');
    if ($value !== '' && !is_callable(explode('::', $value))) {
      $form_state->setErrorByName('value', $this->t('%callback is not a callable static method.', ['%callback' => $value]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);

    $this->configuration['value'] = $form_state->getValue('value');
  }

  /**
   * {@inheritdoc}
   */
  public function getConstraintOptions(): array {
    $constraintOptions = [];

    // Symfony's Callback constraint constructor parameter is named
    // $callback, not $value. Drupal's ConstraintFactory spreads this array
    // as named arguments, so a 'value' key here fatals with "Unknown named
    // parameter $value" instead of ever reaching the callback comparison.
    $callback = explode("::", (string) $this->configuration['value']);
    if (!is_callable($callback)) {
      // The callback class or method is gone, for example after a module was
      // uninstalled. Fail validation instead of throwing an error.
      $this->logger->error('The field validation callback %callback does not exist.', ['%callback' => $this->configuration['value']]);
      $constraintOptions['callback'] = [static::class, 'missingCallback'];
      return $constraintOptions;
    }
    $constraintOptions['callback'] = $callback;
    return $constraintOptions;
  }

  /**
   * Adds a violation for a rule whose callback does not exist.
   *
   * @param mixed $value
   *   The validated value.
   * @param \Symfony\Component\Validator\Context\ExecutionContextInterface $context
   *   The execution context.
   */
  public static function missingCallback(mixed $value, ExecutionContextInterface $context): void {
    $context->addViolation('This value could not be validated.');
  }

  /**
   * {@inheritdoc}
   */
  public function getReplacedConstraintOptions(array $params): array {
    $constraintOptions = $this->getConstraintOptions();

    return $constraintOptions;
  }

}
