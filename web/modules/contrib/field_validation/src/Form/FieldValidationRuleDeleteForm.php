<?php

namespace Drupal\field_validation\Form;

use Drupal\Component\Plugin\Exception\PluginNotFoundException;
use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\field_validation\FieldValidationRuleSetInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Form for deleting a fieldValidationRule.
 */
class FieldValidationRuleDeleteForm extends ConfirmFormBase {

  /**
   * The fieldValidationRuleSet containing the rule to be deleted.
   *
   * @var \Drupal\field_validation\FieldValidationRuleSetInterface|null
   */
  protected $fieldValidationRuleSet;

  /**
   * The fieldValidationRule to be deleted.
   *
   * @var \Drupal\field_validation\FieldValidationRuleInterface
   */
  protected $fieldValidationRule;

  /**
   * {@inheritdoc}
   */
  public function getQuestion(): TranslatableMarkup {
    return $this->t('Are you sure you want to delete the @rule rule from the %ruleset field validation rule set?', [
      '%ruleset' => $this->fieldValidationRuleSet->label(),
      '@rule' => $this->fieldValidationRule->label(),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText(): TranslatableMarkup {
    return $this->t('Delete');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl(): Url {
    return $this->fieldValidationRuleSet->toUrl('edit-form');
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'field_validation_rule_delete_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?FieldValidationRuleSetInterface $field_validation_rule_set = NULL, $field_validation_rule = NULL): array {
    $this->fieldValidationRuleSet = $field_validation_rule_set;
    try {
      $this->fieldValidationRule = $this->fieldValidationRuleSet->getFieldValidationRule($field_validation_rule);
    }
    catch (PluginNotFoundException $e) {
      // The rule was already deleted, e.g. from another tab.
      throw new NotFoundHttpException("Invalid field_validation_rule id: '$field_validation_rule'.");
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->fieldValidationRuleSet->deleteFieldValidationRule($this->fieldValidationRule);
    $this->messenger()->addMessage($this->t('The rule %name has been deleted.', ['%name' => $this->fieldValidationRule->label()]));
    $form_state->setRedirectUrl($this->fieldValidationRuleSet->toUrl('edit-form'));
  }

}
