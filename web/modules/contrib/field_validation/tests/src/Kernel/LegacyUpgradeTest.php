<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Kernel;

use Drupal\field_validation\Hook\FieldValidationRequirements;
use Drupal\field_validation\RuleSetPluginChecker;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests upgrading 8.x-1.x rule sets while field_validation_legacy is off.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class LegacyUpgradeTest extends FieldValidationKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->createTestField('string');
  }

  /**
   * Tests that the hardcoded legacy plugin IDs match the submodule.
   */
  public function testLegacyPluginIds(): void {
    $this->container->get('module_installer')->install(['field_validation_legacy']);
    $ids = [];
    foreach ($this->container->get('plugin.manager.field_validation.field_validation_rule')->getDefinitions() as $id => $definition) {
      if ($definition['provider'] === 'field_validation_legacy') {
        $ids[] = $id;
      }
    }
    sort($ids);
    $expected = RuleSetPluginChecker::LEGACY_PLUGIN_IDS;
    sort($expected);
    $this->assertSame($expected, $ids);
  }

  /**
   * Tests an 8.x-1.x rule set before and after the update.
   */
  public function testUpdateEnablesLegacy(): void {
    $this->writeRuleSetConfig('integer_field_validation_rule', ['min' => '1', 'max' => '100']);

    // Building field definitions must not throw for the missing plugin.
    $this->assertSame([], $this->getFieldViolations($this->createTestEntity('abc')));
    $requirements = $this->container->get(FieldValidationRequirements::class)->runtime();
    $this->assertArrayHasKey('field_validation_missing_rules', $requirements);
    $description = (string) $requirements['field_validation_missing_rules']['description'];
    $this->assertStringContainsString('integer_field_validation_rule', $description);
    $this->assertStringContainsString('Field Validation legacy module', $description);

    $this->container->get('module_handler')->loadInclude('field_validation', 'install');
    $message = field_validation_update_10301();
    $this->assertStringContainsString(static::RULE_SET, $message);
    $this->assertTrue($this->container->get('module_handler')->moduleExists('field_validation_legacy'));

    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();
    $this->assertSame(['Integer please.'], $this->getViolationMessages($this->getFieldViolations($this->createTestEntity('abc'))));
    $this->assertSame([], $this->container->get(FieldValidationRequirements::class)->runtime());
  }

  /**
   * Tests that the update leaves sites without 8.x-1.x rules alone.
   */
  public function testUpdateWithoutLegacyRules(): void {
    $this->addRule('not_blank_constraint_rule', []);
    $this->container->get('module_handler')->loadInclude('field_validation', 'install');
    field_validation_update_10301();
    $this->assertFalse($this->container->get('module_handler')->moduleExists('field_validation_legacy'));
  }

  /**
   * Writes a rule set as 8.x-1.1 stored it.
   *
   * Writes to the config storage directly: the schema of the legacy rule is
   * not known while field_validation_legacy is not installed, and the
   * plugin collection cannot be built either.
   *
   * @param string $plugin_id
   *   The rule plugin ID.
   * @param array $data
   *   The rule configuration.
   */
  protected function writeRuleSetConfig(string $plugin_id, array $data): void {
    $uuid = $this->container->get('uuid')->generate();
    $this->container->get('config.storage')->write('field_validation.rule_set.' . static::RULE_SET, [
      'langcode' => 'en',
      'status' => TRUE,
      'dependencies' => [],
      'name' => static::RULE_SET,
      'label' => 'Entity test',
      'entity_type' => static::ENTITY_TYPE,
      'bundle' => static::BUNDLE,
      'field_validation_rules' => [
        $uuid => [
          'id' => $plugin_id,
          'title' => 'Legacy rule',
          'weight' => 1,
          'uuid' => $uuid,
          'field_name' => static::FIELD_NAME,
          'column' => 'value',
          'data' => $data,
          'error_message' => 'Integer please.',
          'roles' => [],
          'condition' => [],
        ],
      ],
    ]);
    $this->container->get('config.factory')->reset();
    $this->container->get('entity_type.manager')->getStorage('field_validation_rule_set')->resetCache();
    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();
  }

}
