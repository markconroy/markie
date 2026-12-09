<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Traits;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\field_validation\FieldValidationRuleSetInterface;

/**
 * Shared setup for field_validation Functional and FunctionalJavascript tests.
 */
trait FieldValidationTestTrait {

  /**
   * Creates the article content type with a plain text field.
   *
   * @param string $field_name
   *   The machine name of the text field to create.
   */
  protected function createArticleWithTextField(string $field_name = 'field_text'): void {
    $this->drupalCreateContentType(['type' => 'article', 'name' => 'Article']);
    FieldStorageConfig::create([
      'entity_type' => 'node',
      'field_name' => $field_name,
      'type' => 'string',
    ])->save();
    FieldConfig::create([
      'entity_type' => 'node',
      'field_name' => $field_name,
      'bundle' => 'article',
      'label' => 'Text',
    ])->save();
    $this->container->get('entity_display.repository')
      ->getFormDisplay('node', 'article')
      ->setComponent($field_name, ['type' => 'string_textfield'])
      ->save();
  }

  /**
   * Creates the node_article rule set.
   *
   * @return \Drupal\field_validation\FieldValidationRuleSetInterface
   *   The saved rule set.
   */
  protected function createArticleRuleSet(): FieldValidationRuleSetInterface {
    $rule_set = $this->container->get('entity_type.manager')
      ->getStorage('field_validation_rule_set')
      ->create([
        'name' => 'node_article',
        'label' => 'node article validation',
        'entity_type' => 'node',
        'bundle' => 'article',
      ]);
    $rule_set->save();
    return $rule_set;
  }

  /**
   * Creates the node_article rule set with a Length rule on field_text.
   *
   * The rule allows 3 to 10 characters, with the messages "The text is too
   * short." and "The text is too long.".
   *
   * @param string $validate_mode
   *   The validate mode, "default" or "direct".
   * @param array $roles
   *   (optional) The roles the rule applies to. Defaults to all roles.
   *
   * @return string
   *   The UUID of the new rule.
   */
  protected function createLengthRule(string $validate_mode = 'default', array $roles = []): string {
    $rule_set = $this->createArticleRuleSet();
    $uuid = $rule_set->addFieldValidationRule([
      'id' => 'length_constraint_rule',
      'title' => 'Text length',
      'weight' => 1,
      'field_name' => 'field_text',
      'column' => 'value',
      'error_message' => '',
      'roles' => $roles,
      'data' => [
        'validate_mode' => $validate_mode,
        'min' => 3,
        'max' => 10,
        'minMessage' => 'The text is too short.',
        'maxMessage' => 'The text is too long.',
      ],
    ]);
    $rule_set->save();
    // Rules are attached to the field definitions in hooks, so the cached
    // definitions must be rebuilt. The cache is shared with the web server.
    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();
    return $uuid;
  }

}
