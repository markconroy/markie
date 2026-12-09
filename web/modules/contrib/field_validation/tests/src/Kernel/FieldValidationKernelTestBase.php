<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormState;
use Drupal\Core\Form\FormStateInterface;
use Drupal\entity_test\Entity\EntityTest;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\field_validation\ConstraintFieldValidationRuleBase;
use Drupal\field_validation\FieldValidationRuleSetInterface;
use Drupal\KernelTests\KernelTestBase;
use Symfony\Component\Validator\ConstraintViolationInterface;

/**
 * Base class for field_validation Kernel tests on entity_test fields.
 *
 * Provides helpers to create configurable fields on the "entity_test" bundle
 * of the "entity_test" entity type, attach field validation rules to them
 * through a rule set (the same way the UI does) and collect the violations
 * reported for a single field.
 */
abstract class FieldValidationKernelTestBase extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'user',
    'system',
    'field',
    'text',
    'entity_test',
    'field_validation',
  ];

  /**
   * The entity type the fields under test are attached to.
   */
  protected const ENTITY_TYPE = 'entity_test';

  /**
   * The bundle the fields under test are attached to.
   */
  protected const BUNDLE = 'entity_test';

  /**
   * The rule set name the module derives for the entity type and bundle.
   */
  protected const RULE_SET = 'entity_test_entity_test';

  /**
   * The name of the field under test.
   */
  protected const FIELD_NAME = 'field_under_test';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('entity_test');
    $this->installEntitySchema('user');
    $this->installConfig(['field', 'system', 'user']);
  }

  /**
   * Creates a configurable field on the entity_test bundle.
   *
   * @param string $field_type
   *   The field type plugin ID, e.g. "string", "integer" or "boolean".
   * @param int $cardinality
   *   The field storage cardinality.
   * @param string $field_name
   *   The field name.
   */
  protected function createTestField(string $field_type, int $cardinality = 1, string $field_name = self::FIELD_NAME): void {
    FieldStorageConfig::create([
      'field_name' => $field_name,
      'entity_type' => static::ENTITY_TYPE,
      'type' => $field_type,
      'cardinality' => $cardinality,
    ])->save();
    FieldConfig::create([
      'field_name' => $field_name,
      'entity_type' => static::ENTITY_TYPE,
      'bundle' => static::BUNDLE,
      'label' => 'Field under test',
    ])->save();
  }

  /**
   * Adds a field validation rule to the entity_test rule set and saves it.
   *
   * The field definition cache is cleared afterwards so that the constraints
   * attached by hook_entity_bundle_field_info_alter() pick up the new rule,
   * and the rule set storage cache is reset so validation loads the rule
   * set exactly as it was stored in configuration.
   *
   * @param string $rule_id
   *   The field validation rule plugin ID.
   * @param array $data
   *   The rule plugin configuration ("data").
   * @param string $validate_mode
   *   The validate mode: "default" or "direct".
   * @param string $field_name
   *   The field the rule applies to.
   * @param string $column
   *   The field property (column) the rule applies to.
   *
   * @return \Drupal\field_validation\FieldValidationRuleSetInterface
   *   The saved rule set.
   */
  protected function addRule(string $rule_id, array $data, string $validate_mode = 'default', string $field_name = self::FIELD_NAME, string $column = 'value'): FieldValidationRuleSetInterface {
    $data['validate_mode'] = $validate_mode;
    return $this->addRuleConfiguration([
      'id' => $rule_id,
      'title' => $rule_id,
      'weight' => 1,
      'field_name' => $field_name,
      'column' => $column,
      'error_message' => '',
      'data' => $data,
    ]);
  }

  /**
   * Adds a full rule configuration to the entity_test rule set and saves it.
   *
   * @param array $configuration
   *   The rule configuration, as returned by getConfiguration().
   *
   * @return \Drupal\field_validation\FieldValidationRuleSetInterface
   *   The saved rule set.
   */
  protected function addRuleConfiguration(array $configuration): FieldValidationRuleSetInterface {
    $storage = $this->container->get('entity_type.manager')->getStorage('field_validation_rule_set');
    /** @var \Drupal\field_validation\FieldValidationRuleSetInterface $rule_set */
    $rule_set = $storage->load(static::RULE_SET) ?? $storage->create([
      'name' => static::RULE_SET,
      'label' => 'Entity test',
      'entity_type' => static::ENTITY_TYPE,
      'bundle' => static::BUNDLE,
    ]);
    $rule_set->addFieldValidationRule($configuration);
    $rule_set->save();

    $storage->resetCache();
    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();

    return $rule_set;
  }

  /**
   * Creates an unconfigured instance of a constraint rule plugin.
   *
   * @param string $rule_id
   *   The field validation rule plugin ID.
   * @param array $configuration
   *   The plugin configuration.
   *
   * @return \Drupal\field_validation\ConstraintFieldValidationRuleBase
   *   The rule plugin.
   */
  protected function createRulePlugin(string $rule_id, array $configuration = []): ConstraintFieldValidationRuleBase {
    $rule = $this->container->get('plugin.manager.field_validation.field_validation_rule')->createInstance($rule_id, $configuration);
    $this->assertInstanceOf(ConstraintFieldValidationRuleBase::class, $rule);
    return $rule;
  }

  /**
   * Returns the IDs of all constraint based field validation rule plugins.
   *
   * @return string[]
   *   The plugin IDs, sorted.
   */
  protected function getConstraintRuleIds(): array {
    $ids = [];
    $manager = $this->container->get('plugin.manager.field_validation.field_validation_rule');
    foreach ($manager->getDefinitions() as $id => $definition) {
      if (is_subclass_of($definition['class'], ConstraintFieldValidationRuleBase::class)) {
        $ids[] = $id;
      }
    }
    sort($ids);
    return $ids;
  }

  /**
   * Submits a rule plugin's configuration form with the given values.
   *
   * The form is built first; every element's "#default_value" is used for
   * values not given, mirroring a browser submission of the untouched form.
   *
   * @param \Drupal\field_validation\ConstraintFieldValidationRuleBase $rule
   *   The rule plugin.
   * @param array $values
   *   Submitted values, keyed by form element name.
   *
   * @return \Drupal\Core\Form\FormStateInterface
   *   The form state. The plugin configuration is only updated when the
   *   validation step did not set errors.
   */
  protected function submitRuleForm(ConstraintFieldValidationRuleBase $rule, array $values): FormStateInterface {
    $form_state = new FormState();
    $form = $rule->buildConfigurationForm([], $form_state);
    $form_state->setValues($values + $this->getFormDefaultValues($form));

    $rule->validateConfigurationForm($form, $form_state);
    if (!$form_state->getErrors()) {
      $rule->submitConfigurationForm($form, $form_state);
    }
    return $form_state;
  }

  /**
   * Returns the values a browser would submit for an untouched form.
   *
   * @param array $form
   *   A flat configuration form.
   *
   * @return array
   *   The default values, keyed by element name.
   */
  protected function getFormDefaultValues(array $form): array {
    $values = [];
    foreach ($form as $key => $element) {
      if (!is_array($element) || !isset($element['#type'])) {
        continue;
      }
      $default = $element['#default_value'] ?? NULL;
      switch ($element['#type']) {
        case 'checkbox':
          $values[$key] = $default ? 1 : 0;
          break;

        case 'checkboxes':
          $values[$key] = [];
          foreach (array_keys($element['#options']) as $option) {
            $values[$key][$option] = in_array($option, (array) $default, TRUE) ? $option : 0;
          }
          break;

        case 'select':
          // Without an empty option, a browser submits the first option.
          $values[$key] = $default ?? (string) array_key_first($element['#options']);
          break;

        default:
          $values[$key] = $default ?? '';
      }
    }
    return $values;
  }

  /**
   * Creates an unsaved test entity with the given field value.
   *
   * @param mixed $value
   *   The value for the field under test.
   * @param string $field_name
   *   The field name.
   *
   * @return \Drupal\entity_test\Entity\EntityTest
   *   The entity.
   */
  protected function createTestEntity(mixed $value, string $field_name = self::FIELD_NAME): EntityTest {
    return EntityTest::create([
      'name' => $this->randomMachineName(),
      $field_name => $value,
    ]);
  }

  /**
   * Validates an entity and returns the violations for one field.
   *
   * @param \Drupal\entity_test\Entity\EntityTest $entity
   *   The entity to validate.
   * @param string $field_name
   *   The field whose violations to return.
   *
   * @return \Symfony\Component\Validator\ConstraintViolationInterface[]
   *   The violations whose property path starts with the field name.
   */
  protected function getFieldViolations(EntityTest $entity, string $field_name = self::FIELD_NAME): array {
    return array_values(array_filter(
      iterator_to_array($entity->validate()),
      static fn (ConstraintViolationInterface $violation): bool => str_starts_with($violation->getPropertyPath(), $field_name),
    ));
  }

  /**
   * Returns the messages of a list of violations, without markup.
   *
   * @param \Symfony\Component\Validator\ConstraintViolationInterface[] $violations
   *   The violations.
   *
   * @return string[]
   *   The plain text messages.
   */
  protected function getViolationMessages(array $violations): array {
    return array_map(
      static fn (ConstraintViolationInterface $violation): string => Html::decodeEntities(strip_tags((string) $violation->getMessage())),
      $violations,
    );
  }

}
