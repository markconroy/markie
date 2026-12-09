<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Kernel\Plugin\Validation\Constraint;

use Drupal\Core\TypedData\DataDefinition;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the constraint plugins field_validation provides.
 *
 * The constraints behind the field validation rules are covered through the
 * rules. This covers the plugin registration of all of them, and validates
 * the constraints that no rule uses.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class ConstraintPluginTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['field_validation'];

  /**
   * Tests that every constraint class in the module is a registered plugin.
   */
  public function testConstraintPluginsRegistered(): void {
    $namespace = 'Drupal\field_validation\Plugin\Validation\Constraint\\';
    $directory = $this->root . '/' . $this->container->get('extension.list.module')->getPath('field_validation') . '/src/Plugin/Validation/Constraint';
    $classes = [];
    foreach (glob($directory . '/*Constraint.php') as $file) {
      $classes[] = $namespace . basename($file, '.php');
    }
    $this->assertNotEmpty($classes);

    $definitions = $this->container->get('validation.constraint')->getDefinitions();
    $registered = [];
    foreach ($definitions as $id => $definition) {
      if (str_starts_with($definition['class'], $namespace)) {
        $registered[$definition['class']] = $id;
      }
    }

    // Core registers the Symfony constraints these plugins extend under the
    // same plugin IDs, which take precedence and behave the same. Drupal 10
    // core does not register PositiveOrZero, so the module's plugin is used.
    $candidates = [
      'Choice' => $namespace . 'ChoiceConstraint',
      'PositiveOrZero' => $namespace . 'PositiveOrZeroConstraint',
    ];
    $shadowed = [];
    foreach ($candidates as $id => $class) {
      if ($definitions[$id]['class'] !== $class) {
        $this->assertSame(get_parent_class($class), $definitions[$id]['class']);
        $shadowed[$id] = $class;
      }
    }
    $classes = array_diff($classes, $shadowed);
    sort($classes);
    $registered_classes = array_keys($registered);
    sort($registered_classes);
    $this->assertSame($classes, $registered_classes);
  }

  /**
   * Constraints without a rule, with a valid and an invalid value each.
   *
   * @return array<string, array{string, array, string, mixed, mixed, string}>
   *   Rows of: constraint ID, options, data type, valid value, invalid value,
   *   expected message.
   */
  public static function constraintProvider(): array {
    return [
      'Choice' => [
        'Choice',
        ['choices' => ['red', 'green']],
        'string',
        'green',
        'blue',
        'The value you selected is not a valid choice.',
      ],
      'Choice: multiple' => [
        'Choice',
        ['choices' => ['red', 'green'], 'multiple' => TRUE, 'multipleMessage' => 'Custom Choice message.'],
        'any',
        ['red', 'green'],
        ['red', 'blue'],
        'Custom Choice message.',
      ],
      'NoSuspiciousCharacters' => [
        'NoSuspiciousCharacters',
        ['restrictionLevelMessage' => 'Custom NoSuspiciousCharacters message.'],
        'string',
        'Drupal',
        'Drupаl',
        'Custom NoSuspiciousCharacters message.',
      ],
      'Timezone' => [
        'Timezone',
        ['message' => 'Custom Timezone message.'],
        'string',
        'Europe/Berlin',
        'Europe/Atlantis',
        'Custom Timezone message.',
      ],
      'Type' => [
        'Type',
        ['type' => 'digit', 'message' => 'Custom Type message.'],
        'string',
        '123',
        '12a',
        'Custom Type message.',
      ],
    ];
  }

  /**
   * Tests a constraint that no field validation rule uses.
   *
   * @dataProvider constraintProvider
   */
  #[DataProvider('constraintProvider')]
  public function testConstraint(string $constraint_id, array $options, string $data_type, mixed $valid_value, mixed $invalid_value, string $message): void {
    if ($constraint_id === 'NoSuspiciousCharacters' && !class_exists(\Spoofchecker::class)) {
      $this->markTestSkipped('The NoSuspiciousCharacters constraint requires the intl extension Spoofchecker class.');
    }
    $typed_data_manager = $this->container->get('typed_data_manager');
    $definition = DataDefinition::create($data_type)->addConstraint($constraint_id, $options);

    $violations = $typed_data_manager->create($definition, $valid_value)->validate();
    $this->assertCount(0, $violations, (string) $violations);

    $violations = $typed_data_manager->create($definition, $invalid_value)->validate();
    $this->assertCount(1, $violations, (string) $violations);
    $this->assertSame($message, strip_tags((string) $violations[0]->getMessage()));
  }

}
