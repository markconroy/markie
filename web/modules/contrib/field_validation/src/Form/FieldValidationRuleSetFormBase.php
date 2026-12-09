<?php

namespace Drupal\field_validation\Form;

use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Form\FormStateInterface;

/**
 * Base form for FieldValidationRuleSet add and edit forms.
 */
abstract class FieldValidationRuleSetFormBase extends EntityForm {

  /**
   * The entity being used by this form.
   *
   * @var \Drupal\field_validation\FieldValidationRuleSetInterface
   */
  protected $entity;

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state): int {
    $return = parent::save($form, $form_state);
    $form_state->setRedirectUrl($this->entity->toUrl('edit-form'));
    return $return;
  }

}
