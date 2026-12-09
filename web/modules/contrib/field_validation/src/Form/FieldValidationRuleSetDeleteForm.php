<?php

namespace Drupal\field_validation\Form;

use Drupal\Core\Entity\EntityDeleteForm;

/**
 * Creates a form to delete FieldValidationRuleSet.
 */
class FieldValidationRuleSetDeleteForm extends EntityDeleteForm {

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to delete the field validation rule set %ruleset?', ['%ruleset' => $this->entity->label()]);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('If this field validation rule set is in use on the site, this field validation rule set will be permanently deleted.');
  }

}
