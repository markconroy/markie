<?php

namespace Drupal\field_validation\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Entity\Attribute\ConfigEntityType;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityWithPluginCollectionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\field_validation\FieldValidationRuleInterface;
use Drupal\field_validation\FieldValidationRulePluginCollection;
use Drupal\field_validation\FieldValidationRuleSetInterface;
use Drupal\field_validation\FieldValidationRuleSetListBuilder;
use Drupal\field_validation\Form\FieldValidationRuleSetAddForm;
use Drupal\field_validation\Form\FieldValidationRuleSetDeleteForm;
use Drupal\field_validation\Form\FieldValidationRuleSetEditForm;

/**
 * Defines a field validation rule set configuration entity.
 *
 * The annotation is for Drupal 10, which does not discover entity types from
 * attributes. Keep it in sync with the attribute.
 *
 * @ConfigEntityType(
 *   id = "field_validation_rule_set",
 *   label = @Translation("Field validation rule set"),
 *   handlers = {
 *     "form" = {
 *       "add" = "Drupal\field_validation\Form\FieldValidationRuleSetAddForm",
 *       "edit" = "Drupal\field_validation\Form\FieldValidationRuleSetEditForm",
 *       "delete" = "Drupal\field_validation\Form\FieldValidationRuleSetDeleteForm",
 *     },
 *     "list_builder" = "Drupal\field_validation\FieldValidationRuleSetListBuilder",
 *   },
 *   admin_permission = "administer field validation rule set",
 *   config_prefix = "rule_set",
 *   entity_keys = {
 *     "id" = "name",
 *     "label" = "label"
 *   },
 *   links = {
 *     "edit-form" = "/admin/structure/field_validation/manage/{field_validation_rule_set}",
 *     "delete-form" = "/admin/structure/field_validation/manage/{field_validation_rule_set}/delete",
 *     "collection" = "/admin/structure/field_validation",
 *   },
 *   config_export = {
 *     "name",
 *     "label",
 *     "entity_type",
 *     "bundle",
 *     "field_validation_rules",
 *   }
 * )
 */
#[ConfigEntityType(
  id: 'field_validation_rule_set',
  label: new TranslatableMarkup('Field validation rule set'),
  config_prefix: 'rule_set',
  entity_keys: [
    'id' => 'name',
    'label' => 'label',
  ],
  handlers: [
    'form' => [
      'add' => FieldValidationRuleSetAddForm::class,
      'edit' => FieldValidationRuleSetEditForm::class,
      'delete' => FieldValidationRuleSetDeleteForm::class,
    ],
    'list_builder' => FieldValidationRuleSetListBuilder::class,
  ],
  links: [
    'edit-form' => '/admin/structure/field_validation/manage/{field_validation_rule_set}',
    'delete-form' => '/admin/structure/field_validation/manage/{field_validation_rule_set}/delete',
    'collection' => '/admin/structure/field_validation',
  ],
  admin_permission: 'administer field validation rule set',
  config_export: [
    'name',
    'label',
    'entity_type',
    'bundle',
    'field_validation_rules',
  ],
)]
class FieldValidationRuleSet extends ConfigEntityBase implements FieldValidationRuleSetInterface, EntityWithPluginCollectionInterface {


  /**
   * The name of the FieldValidationRuleSet.
   *
   * @var string
   */
  protected $name;

  /**
   * The FieldValidationRuleSet label.
   *
   * @var string
   */
  protected $label;

  /**
   * The entity type of FieldValidationRuleSet.
   *
   * @var string
   */
  protected $entity_type;

  /**
   * The bundle of FieldValidationRuleSet.
   *
   * @var string
   */
  protected $bundle;

  /**
   * The array of fieldValidationRules for this FieldValidationRuleSet.
   *
   * @var array
   */
  protected $field_validation_rules = [];

  /**
   * The field validation rule plugin collection for this rule set.
   *
   * @var \Drupal\field_validation\FieldValidationRulePluginCollection
   */
  protected $fieldValidationRulesCollection;

  /**
   * {@inheritdoc}
   */
  public function id(): string|int|null {
    return $this->name;
  }

  /**
   * {@inheritdoc}
   */
  public function postSave(EntityStorageInterface $storage, $update = TRUE) {
    parent::postSave($storage, $update);
    // Rules are attached to the field definitions in hooks, so the cached
    // field definitions must be rebuilt.
    \Drupal::service('entity_field.manager')->clearCachedFieldDefinitions();
  }

  /**
   * {@inheritdoc}
   */
  public static function postDelete(EntityStorageInterface $storage, array $entities) {
    parent::postDelete($storage, $entities);
    \Drupal::service('entity_field.manager')->clearCachedFieldDefinitions();
  }

  /**
   * {@inheritdoc}
   */
  public function deleteFieldValidationRule(FieldValidationRuleInterface $field_validation_rule) {
    $this->getFieldValidationRules()->removeInstanceId($field_validation_rule->getUuid());
    $this->save();
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function onDependencyRemoval(array $dependencies): bool {
    $changed = parent::onDependencyRemoval($dependencies);

    // A rule set depends on every module that provides one of its rule
    // plugins. Without this, uninstalling such a module (for example
    // field_validation_legacy) would delete the whole rule set, including
    // the rules from other modules. Remove only the affected rules instead.
    $modules = $dependencies['module'] ?? [];
    if (!$modules) {
      return $changed;
    }
    $rules = $this->getFieldValidationRules();
    foreach ($rules->getInstanceIds() as $instance_id) {
      $provider = $rules->get($instance_id)->getPluginDefinition()['provider'] ?? NULL;
      if (in_array($provider, $modules, TRUE)) {
        $rules->removeInstanceId($instance_id);
        $changed = TRUE;
      }
    }
    return $changed;
  }

  /**
   * {@inheritdoc}
   */
  public function getFieldValidationRule($field_validation_rule) {
    return $this->getFieldValidationRules()->get($field_validation_rule);
  }

  /**
   * {@inheritdoc}
   */
  public function getFieldValidationRules() {
    if (!$this->fieldValidationRulesCollection) {
      $this->fieldValidationRulesCollection = new FieldValidationRulePluginCollection($this->getFieldValidationRulePluginManager(), $this->field_validation_rules);
      $this->fieldValidationRulesCollection->sort();
    }
    return $this->fieldValidationRulesCollection;
  }

  /**
   * {@inheritdoc}
   */
  public function getPluginCollections(): array {
    return ['field_validation_rules' => $this->getFieldValidationRules()];
  }

  /**
   * {@inheritdoc}
   */
  public function addFieldValidationRule(array $configuration) {
    $configuration['uuid'] = $this->uuidGenerator()->generate();
    $this->getFieldValidationRules()->addInstanceId($configuration['uuid'], $configuration);
    return $configuration['uuid'];
  }

  /**
   * {@inheritdoc}
   */
  public function getName() {
    return $this->get('name');
  }

  /**
   * {@inheritdoc}
   */
  public function setName($name) {
    $this->set('name', $name);
    return $this;
  }

  /**
   * Returns the FieldValidationRule plugin manager.
   *
   * @return \Drupal\Component\Plugin\PluginManagerInterface
   *   The FieldValidationRule plugin manager.
   */
  protected function getFieldValidationRulePluginManager() {
    return \Drupal::service('plugin.manager.field_validation.field_validation_rule');
  }

  /**
   * {@inheritdoc}
   */
  public function getAttachedEntityType() {
    return $this->get('entity_type');
  }

  /**
   * {@inheritdoc}
   */
  public function setAttachedEntityType($entity_type) {
    $this->set('entity_type', $entity_type);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getAttachedBundle() {
    return $this->get('bundle');
  }

  /**
   * {@inheritdoc}
   */
  public function setAttachedBundle($bundle) {
    $this->set('bundle', $bundle);
    return $this;
  }

}
