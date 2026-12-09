<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\FunctionalJavascript;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that a constraint rule is enforced on the node form.
 *
 * The same rule is tested through JSON:API in
 * \Drupal\Tests\field_validation\Functional\ConstraintJsonApiTest.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class ConstraintNodeFormTest extends FieldValidationWebDriverTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->createArticleWithTextField();
    $this->drupalLogin($this->drupalCreateUser([
      'create article content',
      'edit own article content',
    ]));
  }

  /**
   * Tests the rule in "default" mode, run by FieldValidationConstraint.
   */
  public function testDefaultMode(): void {
    $this->createLengthRule('default');
    $this->assertLengthRuleEnforced();
  }

  /**
   * Tests the rule in "direct" mode, attached straight to the field.
   */
  public function testDirectMode(): void {
    $this->createLengthRule('direct');
    $this->assertLengthRuleEnforced();
  }

  /**
   * Tests that a rule scoped to a role is skipped for other users.
   */
  public function testRoleScopedRuleSkipped(): void {
    $this->drupalCreateRole([], 'editor', 'Editor');
    $this->createLengthRule('default', ['editor' => 'editor']);

    $this->drupalGet('node/add/article');
    $page = $this->getSession()->getPage();
    $page->fillField('title[0][value]', 'Short text allowed');
    $page->fillField('field_text[0][value]', 'ab');
    $this->takeScreenshot('short_value_other_role');
    $page->pressButton('Save');
    $this->assertWaitForText('Article Short text allowed has been created.');
    $this->takeScreenshot('saved');
  }

  /**
   * Submits invalid and valid values and checks the outcome.
   */
  protected function assertLengthRuleEnforced(): void {
    $session = $this->assertSession();
    $page = $this->getSession()->getPage();

    $this->drupalGet('node/add/article');
    $this->takeScreenshot('add_form');

    $page->fillField('title[0][value]', 'Length test');
    $page->fillField('field_text[0][value]', 'ab');
    $page->pressButton('Save');
    $this->assertWaitForText('The text is too short.');
    $this->takeScreenshot('too_short');

    $page->fillField('field_text[0][value]', 'abcdefghijklmnop');
    $page->pressButton('Save');
    $this->assertWaitForText('The text is too long.');
    $session->pageTextNotContains('The text is too short.');
    $this->takeScreenshot('too_long');

    $page->fillField('field_text[0][value]', 'just right');
    $page->pressButton('Save');
    $this->assertWaitForText('Article Length test has been created.');
    $this->takeScreenshot('saved');

    $nodes = $this->container->get('entity_type.manager')
      ->getStorage('node')
      ->loadByProperties(['title' => 'Length test']);
    $this->assertCount(1, $nodes);
    $node = reset($nodes);
    $this->assertSame('just right', $node->get('field_text')->value);

    // The rule also applies when editing.
    $this->drupalGet($node->toUrl('edit-form'));
    $page->fillField('field_text[0][value]', 'x');
    $page->pressButton('Save');
    $this->assertWaitForText('The text is too short.');
    $this->takeScreenshot('edit_too_short');
  }

}
