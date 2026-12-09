<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\FunctionalJavascript;

use Drupal\field_validation\FieldValidationRuleSetInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the rule set and rule admin forms in a real browser.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class FieldValidationAdminFormsTest extends FieldValidationWebDriverTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->createArticleWithTextField();
    $this->drupalCreateRole([], 'editor', 'Editor');
    $this->drupalLogin($this->drupalCreateUser([
      'administer field validation rule set',
      'access administration pages',
      'view the administration theme',
    ]));
  }

  /**
   * Tests adding, editing and deleting a rule set.
   */
  public function testRuleSetForms(): void {
    $session = $this->assertSession();
    $page = $this->getSession()->getPage();

    $this->drupalGet('admin/structure/field_validation');
    $session->pageTextContains('There are currently no rule set.');
    $this->takeScreenshot('empty_collection');

    $this->clickLink('Add field validation rule set');
    $session->addressEquals('admin/structure/field_validation/add');
    $this->takeScreenshot('add_form');

    // Choosing the entity type rebuilds the bundle select over AJAX.
    $page->selectFieldOption('entity_type', 'node');
    $this->assertNotEmpty($session->waitForElement('css', 'select[name="bundle"] option[value="article"]'));
    $page->selectFieldOption('bundle', 'article');
    $this->takeScreenshot('add_form_filled');
    $page->pressButton('Create new field validation rule set');

    $this->assertWaitForText('Field validation rule set node article validation was created.');
    $session->addressEquals('admin/structure/field_validation/manage/node_article');
    $this->takeScreenshot('edit_form');

    $rule_set = $this->loadRuleSet('node_article');
    $this->assertNotNull($rule_set);
    $this->assertSame('node', $rule_set->getAttachedEntityType());
    $this->assertSame('article', $rule_set->getAttachedBundle());
    $this->assertSame('node article validation', $rule_set->label());

    // A second rule set for the same bundle is refused.
    $this->drupalGet('admin/structure/field_validation/add');
    $page->selectFieldOption('entity_type', 'node');
    $this->assertNotEmpty($session->waitForElement('css', 'select[name="bundle"] option[value="article"]'));
    $page->selectFieldOption('bundle', 'article');
    $page->pressButton('Create new field validation rule set');
    $this->assertWaitForText('A field validation rule set already exists for this bundle');
    $this->takeScreenshot('add_form_duplicate');

    // The collection lists the rule set.
    $this->drupalGet('admin/structure/field_validation');
    $session->pageTextContains('node article validation');
    $this->takeScreenshot('collection');

    $this->drupalGet('admin/structure/field_validation/manage/node_article/delete');
    $session->pageTextContains('If this field validation rule set is in use on the site, this field validation rule set will be permanently deleted.');
    $this->takeScreenshot('delete_form');
    $page->pressButton('Delete');
    $this->assertWaitForText('There are currently no rule set.');
    $this->takeScreenshot('collection_after_delete');
    $this->assertNull($this->loadRuleSet('node_article'));
  }

  /**
   * Tests adding, editing and deleting a rule in a rule set.
   */
  public function testRuleForms(): void {
    $session = $this->assertSession();
    $page = $this->getSession()->getPage();
    $this->createArticleRuleSet();

    // An "Add" without a field and rule is refused.
    $this->drupalGet('admin/structure/field_validation/manage/node_article');
    $page->pressButton('Add');
    $this->assertWaitForText('Select a rule to add.');
    $session->pageTextContains('Select a field to validate.');
    $this->takeScreenshot('edit_form_add_without_choice');

    $page->selectFieldOption('field_name', 'field_text');
    $page->selectFieldOption('new', 'length_constraint_rule');
    $this->takeScreenshot('edit_form_choose_rule');
    $page->pressButton('Add');
    $this->assertWaitForText('Field Validation Rule title');
    $session->addressEquals('admin/structure/field_validation/manage/node_article/add/length_constraint_rule');
    $this->assertSame('field_text', $session->fieldExists('field_name')->getValue());
    $this->takeScreenshot('add_rule_form');

    // Length needs at least one of min and max.
    $page->fillField('title', 'Text length');
    $page->selectFieldOption('column', 'value');
    $page->pressButton('Add Rule');
    $this->assertWaitForText('Either Min or Max must be given for the Length constraint.');
    $this->takeScreenshot('add_rule_form_missing_min_max');

    $page->fillField('title', 'Text length');
    $page->selectFieldOption('column', 'value');
    $page->fillField('data[min]', '3');
    $page->fillField('data[max]', '10');
    $page->checkField('roles[editor]');
    $page->find('css', 'details[data-drupal-selector="edit-condition"] > summary')->click();
    $this->assertNotEmpty($session->waitForElementVisible('css', 'select[name="condition[operator]"]'));
    $page->selectFieldOption('condition[field]', 'title');
    $page->selectFieldOption('condition[operator]', 'not_empty');
    $this->takeScreenshot('add_rule_form_filled');
    $page->pressButton('Add Rule');

    $this->assertWaitForText('The rule was successfully applied.');
    $session->addressEquals('admin/structure/field_validation/manage/node_article');
    $session->elementTextContains('css', '#field-validation-rule-set-rules', 'Text length');
    $session->elementTextContains('css', '#field-validation-rule-set-rules', 'length_constraint_rule');
    $this->takeScreenshot('edit_form_with_rule');

    $configuration = $this->getOnlyRuleConfiguration();
    $this->assertSame('length_constraint_rule', $configuration['id']);
    $this->assertSame('Text length', $configuration['title']);
    $this->assertSame('field_text', $configuration['field_name']);
    $this->assertSame('value', $configuration['column']);
    $this->assertSame(['editor' => 'editor'], $configuration['roles']);
    $this->assertSame('title', $configuration['condition']['field']);
    $this->assertSame('not_empty', $configuration['condition']['operator']);
    $this->assertSame('default', $configuration['data']['validate_mode']);
    $this->assertEquals('3', $configuration['data']['min']);
    $this->assertEquals('10', $configuration['data']['max']);

    // Edit the rule.
    $uuid = $configuration['uuid'];
    $this->drupalGet("admin/structure/field_validation/manage/node_article/rules/$uuid");
    $this->assertSame('Text length', $session->fieldExists('title')->getValue());
    $this->assertSame('10', $session->fieldExists('data[max]')->getValue());
    $this->takeScreenshot('edit_rule_form');

    // Direct mode bypasses roles and conditions, so it is refused while
    // either one is set.
    $page->selectFieldOption('data[validate_mode]', 'direct');
    $page->pressButton('Update rule');
    $this->assertWaitForText('"Direct" validate mode does not enforce role or condition scoping');
    $this->takeScreenshot('edit_rule_form_direct_refused');

    $page->selectFieldOption('data[validate_mode]', 'default');
    $page->fillField('title', 'Text length 2-20');
    $page->fillField('data[min]', '2');
    $page->fillField('data[max]', '20');
    $page->uncheckField('roles[editor]');
    $page->pressButton('Update rule');
    $this->assertWaitForText('The rule was successfully applied.');
    $session->elementTextContains('css', '#field-validation-rule-set-rules', 'Text length 2-20');
    $this->takeScreenshot('edit_form_with_updated_rule');

    $configuration = $this->getOnlyRuleConfiguration();
    $this->assertSame($uuid, $configuration['uuid']);
    $this->assertSame('Text length 2-20', $configuration['title']);
    $this->assertSame([], $configuration['roles']);
    $this->assertEquals('2', $configuration['data']['min']);
    $this->assertEquals('20', $configuration['data']['max']);

    // Delete the rule.
    $this->drupalGet("admin/structure/field_validation/manage/node_article/rules/$uuid/delete");
    $session->pageTextContains('Are you sure you want to delete the Text length 2-20 rule');
    $this->takeScreenshot('delete_rule_form');
    $page->pressButton('Delete');
    $this->assertWaitForText('The rule Text length 2-20 has been deleted.');
    $this->takeScreenshot('edit_form_after_rule_delete');
    $this->assertCount(0, $this->loadRuleSet('node_article')->getFieldValidationRules());
  }

  /**
   * Tests that the rule forms return 404 for unknown rules.
   */
  public function testUnknownRule(): void {
    $this->createArticleRuleSet();
    $this->drupalGet('admin/structure/field_validation/manage/node_article/add/no_such_rule');
    $this->assertSession()->pageTextContains('Page not found');
    $this->takeScreenshot('unknown_rule');
  }

  /**
   * Loads a rule set fresh from storage.
   *
   * @param string $id
   *   The rule set ID.
   *
   * @return \Drupal\field_validation\FieldValidationRuleSetInterface|null
   *   The rule set, or NULL if it does not exist.
   */
  protected function loadRuleSet(string $id): ?FieldValidationRuleSetInterface {
    return $this->container->get('entity_type.manager')
      ->getStorage('field_validation_rule_set')
      ->loadUnchanged($id);
  }

  /**
   * Returns the configuration of the only rule in the node_article rule set.
   *
   * @return array
   *   The rule configuration.
   */
  protected function getOnlyRuleConfiguration(): array {
    $rules = $this->loadRuleSet('node_article')->getFieldValidationRules();
    $this->assertCount(1, $rules);
    foreach ($rules as $rule) {
      return $rule->getConfiguration();
    }
    return [];
  }

}
