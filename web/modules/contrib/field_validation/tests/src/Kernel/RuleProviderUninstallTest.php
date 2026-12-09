<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests rule sets when a module that provides some of their rules goes away.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class RuleProviderUninstallTest extends FieldValidationKernelTestBase {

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
    'field_validation_legacy',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    // Uninstalling a module clears its user data.
    $this->installSchema('user', ['users_data']);
  }

  /**
   * Tests that uninstalling field_validation_legacy keeps the other rules.
   */
  public function testUninstallLegacyKeepsRuleSet(): void {
    $this->createTestField('string');
    $this->addRule('not_blank_constraint_rule', []);
    $this->addRuleConfiguration([
      'id' => 'integer_field_validation_rule',
      'title' => 'Legacy integer',
      'weight' => 2,
      'field_name' => static::FIELD_NAME,
      'column' => 'value',
      'error_message' => 'Integer please.',
      'data' => ['min' => '1', 'max' => '100'],
    ]);

    $this->container->get('module_installer')->uninstall(['field_validation_legacy']);

    $storage = $this->container->get('entity_type.manager')->getStorage('field_validation_rule_set');
    $storage->resetCache();
    /** @var \Drupal\field_validation\FieldValidationRuleSetInterface $rule_set */
    $rule_set = $storage->load(static::RULE_SET);
    $this->assertNotNull($rule_set, 'The rule set survives the uninstall.');
    $ids = array_map(static fn ($rule): string => $rule->getPluginId(), iterator_to_array($rule_set->getFieldValidationRules()));
    $this->assertSame(['not_blank_constraint_rule'], array_values($ids));
    $this->assertNotContains('field_validation_legacy', $rule_set->getDependencies()['module'] ?? []);

    // The remaining rule still validates.
    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();
    $this->assertCount(1, $this->getFieldViolations($this->createTestEntity(NULL)));
  }

  /**
   * Tests that uninstalling field_validation still removes its rule sets.
   */
  public function testUninstallFieldValidation(): void {
    $this->createTestField('string');
    $this->addRule('not_blank_constraint_rule', []);
    $this->container->get('module_installer')->uninstall(['field_validation_legacy', 'field_validation']);
    $this->assertSame([], $this->container->get('config.factory')->listAll('field_validation.'));
  }

}
