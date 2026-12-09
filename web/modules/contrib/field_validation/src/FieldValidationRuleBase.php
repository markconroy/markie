<?php

namespace Drupal\field_validation;

use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Plugin\PluginBase;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Field\FieldTypePluginManagerInterface;
use Drupal\Core\Utility\Token;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a base class for FieldValidationRule.
 *
 * @see \Drupal\field_validation\Annotation\FieldValidationRule
 * @see \Drupal\field_validation\FieldValidationRuleInterface
 * @see \Drupal\field_validation\ConfigurableFieldValidationRuleInterface
 * @see \Drupal\field_validation\ConfigurableFieldValidationRuleBase
 * @see \Drupal\field_validation\FieldValidationRuleManager
 * @see plugin_api
 */
abstract class FieldValidationRuleBase extends PluginBase implements FieldValidationRuleInterface, ContainerFactoryPluginInterface {

  /**
   * The FieldValidationRule ID.
   *
   * @var string
   */
  protected $uuid;

  /**
   * The weight of the FieldValidationRule.
   *
   * @var int|string
   */
  protected $weight = '';

  /**
   * The title of the FieldValidationRule.
   *
   * @var string
   */
  protected $title = '';

  /**
   * The field name of the FieldValidationRule.
   *
   * @var string
   */
  protected $fieldName = '';

  /**
   * The column of the FieldValidationRule.
   *
   * @var string
   */
  protected $column = '';

  /**
   * The error message of the FieldValidationRule.
   *
   * @var string
   */
  protected $errorMessage = '';

  /**
   * The user roles to which this rule is applicable.
   *
   * @var string[]
   */
  protected $roles = [];

  /**
   * The field condition to which this rule is applicable.
   *
   * @var array
   */
  protected $condition = [];

  /**
   * A logger instance.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * The token service.
   *
   * @var \Drupal\Core\Utility\Token
   */
  protected $tokenService;

  /**
   * The field type plugin manager.
   *
   * @var \Drupal\Core\Field\FieldTypePluginManagerInterface
   */
  protected FieldTypePluginManagerInterface $fieldTypeManager;

  /**
   * {@inheritdoc}
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, LoggerInterface $logger, Token $token_service) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);

    $this->setConfiguration($configuration);
    $this->logger = $logger;
    $this->tokenService = $token_service;
  }

  /**
   * {@inheritdoc}
   *
   * @return static
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('logger.factory')->get('field_validation'),
      $container->get('token'),
    );
    $instance->fieldTypeManager = $container->get('plugin.manager.field.field_type');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getDerivativeExtension($extension) {
    // Most tabs will not change the extension. This base
    // implementation represents this behavior. Override this method if your
    // tab does change the extension.
    return $extension;
  }

  /**
   * {@inheritdoc}
   */
  public function getSummary() {
    return [
      '#markup' => '',
      '#tab' => [
        'id' => $this->pluginDefinition['id'],
        'label' => $this->label(),
        'description' => $this->pluginDefinition['description'],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function label() {
    return $this->title;
  }

  /**
   * {@inheritdoc}
   */
  public function getUuid() {
    return $this->uuid;
  }

  /**
   * {@inheritdoc}
   */
  public function setWeight($weight) {
    $this->weight = $weight;
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getWeight() {
    return $this->weight;
  }

  /**
   * {@inheritdoc}
   */
  public function setTitle($title) {
    $this->title = $title;
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getTitle() {
    return $this->title;
  }

  /**
   * {@inheritdoc}
   *
   * @return array
   *   The plugin configuration.
   */
  public function getConfiguration() {
    return [
      'uuid' => $this->getUuid(),
      'id' => $this->getPluginId(),
      'title' => $this->getTitle(),
      'weight' => $this->getWeight(),
      'field_name' => $this->getFieldName(),
      'column' => $this->getColumn(),
      'error_message' => $this->getErrorMessage(),
      'roles' => $this->getApplicableRoles(),
      'condition' => $this->getCondition(),
      'data' => $this->configuration,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function setConfiguration(array $configuration) {
    $configuration += [
      'data' => [],
      'uuid' => '',
      'title' => '',
      'weight' => '',
      'field_name' => '',
      'column' => '',
      'error_message' => '',
      'roles' => [],
      'condition' => [],
    ];
    $this->configuration = $configuration['data'] + $this->defaultConfiguration();
    $this->uuid = $configuration['uuid'];
    $this->title = $configuration['title'];
    $this->weight = $configuration['weight'];
    $this->fieldName = $configuration['field_name'];
    $this->column = $configuration['column'];
    $this->errorMessage = $configuration['error_message'];
    $this->roles = $configuration['roles'];
    $this->condition = $configuration['condition'];
    return $this;
  }

  /**
   * {@inheritdoc}
   *
   * @return array
   *   The default plugin configuration.
   */
  public function defaultConfiguration() {
    return [];
  }

  /**
   * {@inheritdoc}
   *
   * @return array
   *   The plugin dependencies, keyed by dependency type.
   */
  public function calculateDependencies() {
    return [];
  }

  /**
   * Returns the field name of the field_validation_rule.
   *
   * @return string
   *   The field name of the field_validation_rule.
   */
  public function getFieldName() {
    return $this->fieldName;
  }

  /**
   * Sets the field name for this field_validation_rule.
   *
   * @param int $field_name
   *   The field name for this field_validation_rule.
   *
   * @return $this
   */
  public function setFieldName($field_name) {
    $this->fieldName = $field_name;
    return $this;
  }

  /**
   * Returns the column of the field_validation_rule.
   *
   * @return string
   *   The column of the field_validation_rule.
   */
  public function getColumn() {
    return $this->column;
  }

  /**
   * Sets the column for this field_validation_rule.
   *
   * @param int $column
   *   The column for this field_validation_rule.
   *
   * @return $this
   */
  public function setColumn($column) {
    $this->column = $column;
    return $this;
  }

  /**
   * Returns the error message of the field_validation_rule.
   *
   * @return string
   *   The error message of the field_validation_rule.
   */
  public function getErrorMessage() {
    return $this->errorMessage;
  }

  /**
   * Sets the error message for this field_validation_rule.
   *
   * @param int $error_message
   *   The error message for this field_validation_rule.
   *
   * @return $this
   */
  public function setErrorMessage($error_message) {
    $this->errorMessage = $error_message;
    return $this;
  }

  /**
   * Returns the replaced error message with token.
   *
   * @return string
   *   The error message to display.
   */
  public function getReplacedErrorMessage(array $params) {
    $error_message = $this->errorMessage;

    $data = $this->getTokenData($params);
    if (empty($data)) {
      return $error_message;
    }

    $error_message = $this->tokenService->replace($error_message, $data);

    return $error_message;
  }

  /**
   * {@inheritdoc}
   */
  public function validate($params) {
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function getApplicableRoles() {
    return $this->roles;
  }

  /**
   * {@inheritdoc}
   */
  public function setApplicableRoles(array $roles) {
    $this->roles = $roles;
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getCondition() {
    return $this->condition;
  }

  /**
   * {@inheritdoc}
   */
  public function setCondition(array $condition) {
    $this->condition = $condition;
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function checkCondition(ContentEntityInterface $entity) {
    $condition = $this->condition;
    $field_name = $condition['field'] ?? "";
    $operator = $condition['operator'] ?? "";
    if (empty($field_name) || empty($operator)) {
      return TRUE;
    }
    $value = $condition['value'] ?? "";

    $entity_type = $entity->getEntityTypeId();
    // Some entity not use entity_type_id as token type, we need change it.
    switch ($entity_type) {
      case 'taxonomy_term':
        $entity_type = str_replace('taxonomy_', '', $entity_type);
        break;
    }
    $token_data = [$entity_type => $entity];
    $value = $this->tokenService->replace($value, $token_data);
    $field_definition = $entity->getFieldDefinition($field_name);
    if ($field_definition === NULL) {
      // The condition references a field this entity doesn't have - e.g.
      // the field was deleted after the rule was saved, or the rule set
      // config was hand-edited/imported with a typo. Fail closed (skip
      // the rule) instead of fataling on a real form submission.
      $this->logger->warning('Field validation rule condition references non-existent field %field on entity type %entity_type; skipping the condition.', [
        '%field' => $field_name,
        '%entity_type' => $entity->getEntityTypeId(),
      ]);
      return FALSE;
    }
    $main_property = $field_definition->getFieldStorageDefinition()->getMainPropertyName() ?? 'value';

    $field_value = $entity->{$field_name}->{$main_property} ?? NULL;
    switch ($operator) {
      case 'equals':
        return $field_value == $value;

      case 'not_equals':
        return $field_value != $value;

      case 'greater_than':
        return $field_value > $value;

      case 'less_than':
        return $field_value < $value;

      case 'greater_or_equal':
        return $field_value >= $value;

      case 'less_or_equal':
        return $field_value <= $value;

      case 'empty':
        return empty($field_value);

      case 'not_empty':
        return !empty($field_value);

    }

    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function getTokenData($params) {
    $ret = [];
    $items = $params['items'] ?? [];
    if (empty($items)) {
      return $ret;
    }

    // Get entity_type, do we need human name?
    $entity = $items->getEntity();
    $entity_type = $entity->getEntityTypeId();
    // $entity_type = $entity->getEntityType()->label();
    // Get bundle, do we need human name?
    $bundle = $entity->bundle();
    // $entity_type_id = $entity->getEntityTypeId();
    // $bundle_id = $entity->bundle();
    // $bundle_info = \Drupal::service('entity_type.bundle.info')->getBundleInfo($entity_type_id);
    // $bundle = $bundle_info[$bundle_id]['label'];
    // Get field name.
    $field_name = $items->getFieldDefinition()->getLabel();
    $value = $params['value'] ?? "";

    $current_field = [
      'entity_type' => $entity_type,
      'bundle' => $bundle,
      'field_name' => $field_name,
      'value' => $value,
    ];

    // Some entity not use entity_type_id as token type, we need change it.
    switch ($entity_type) {
      case 'taxonomy_term':
        $entity_type = str_replace('taxonomy_', '', $entity_type);
        break;
    }

    $ret = [
      'current_field' => $current_field,
      $entity_type => $entity,
    ];

    return $ret;
  }

}
