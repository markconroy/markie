<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\field_validation\Traits\FieldValidationTestTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests access to the field_validation admin pages.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class AdminAccessTest extends BrowserTestBase {

  use FieldValidationTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['field', 'field_validation', 'node'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Tests that only users with the admin permission reach the admin pages.
   */
  public function testAccess(): void {
    $this->createArticleWithTextField();
    $uuid = $this->createLengthRule();
    $base = 'admin/structure/field_validation';
    $paths = [
      $base,
      "$base/add",
      "$base/manage/node_article",
      "$base/manage/node_article/delete",
      "$base/manage/node_article/add/length_constraint_rule",
      "$base/manage/node_article/rules/$uuid",
      "$base/manage/node_article/rules/$uuid/delete",
    ];

    foreach ($paths as $path) {
      $this->drupalGet($path);
      $this->assertSession()->statusCodeEquals(403);
    }

    $this->drupalLogin($this->drupalCreateUser(['access administration pages', 'administer content types']));
    foreach ($paths as $path) {
      $this->drupalGet($path);
      $this->assertSession()->statusCodeEquals(403);
    }

    $this->drupalLogin($this->drupalCreateUser(['administer field validation rule set']));
    foreach ($paths as $path) {
      $this->drupalGet($path);
      $this->assertSession()->statusCodeEquals(200);
    }
  }

}
