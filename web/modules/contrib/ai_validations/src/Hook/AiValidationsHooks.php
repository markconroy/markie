<?php

declare(strict_types=1);

namespace Drupal\ai_validations\Hook;

use Drupal\Component\Utility\DeprecationHelper;
use Drupal\Core\Extension\ExtensionPathResolver;
use Drupal\Core\Extension\Requirement\RequirementSeverity;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Hook implementations for AI Validations.
 */
final class AiValidationsHooks {

  use StringTranslationTrait;

  public function __construct(
    protected ExtensionPathResolver $extensionPathResolver,
  ) {
  }

  /**
   * Implements hook_form_FORM_ID_alter() for field_validation_rule_form.
   *
   * Registers the procedural _ai_validations_sync_rule_to_collection()
   * submit handler. It stays procedural, referenced by name, because the
   * rule form gets cached and unserialized across requests; see its
   * docblock in ai_validations.module for why an object callable would be
   * unsafe here.
   *
   * @see _ai_validations_sync_rule_to_collection()
   */
  #[Hook('form_field_validation_rule_form_alter')]
  public function formFieldValidationRuleFormAlter(array &$form, FormStateInterface $form_state): void {
    $form['#submit'][] = '_ai_validations_sync_rule_to_collection';
  }

  /**
   * Implements hook_runtime_requirements().
   *
   * Used on Drupal 11.3 and later. Older versions use the procedural
   * ai_validations_requirements() in ai_validations.install, which calls
   * ::sourceRequirements() as well.
   */
  #[Hook('runtime_requirements')]
  public function runtimeRequirements(): array {
    return $this->sourceRequirements();
  }

  /**
   * Builds the requirement warning about the deprecated bundled submodule.
   *
   * @return array
   *   The requirements array, keyed by requirement name.
   */
  public function sourceRequirements(): array {
    $requirements = [];
    $path = $this->extensionPathResolver->getPath('module', 'ai_validations');

    // This can occur if a cache-serving the old container while the standalone
    // is on disk but the bundled path is still resolved. Running cache-rebuild
    // will resolve this automatically.
    if (str_contains($path, '/ai/modules/')) {
      $requirements['ai_validations_source'] = [
        'title' => $this->t('AI Validations'),
        'value' => $this->t('Deprecated bundled version still active'),
        'description' => $this->t(
          'The standalone <code>drupal/ai_validations</code> package is installed but the deprecated bundled submodule is still resolving. Run <code>drush cr</code> to rebuild the cache and complete the migration. See <a href=":url">issue #3552888</a>.',
          [':url' => 'https://www.drupal.org/project/ai/issues/3552888']
        ),
        'severity' => DeprecationHelper::backwardsCompatibleCall(\Drupal::VERSION, '11.2.0', fn() => RequirementSeverity::Warning, fn() => REQUIREMENT_WARNING),
      ];
    }

    return $requirements;
  }

}
