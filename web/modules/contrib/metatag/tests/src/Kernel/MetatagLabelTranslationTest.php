<?php

namespace Drupal\Tests\metatag\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\language\Entity\ConfigurableLanguage;

/**
 * Tests that group and tag labels follow the current interface language.
 *
 * @see https://www.drupal.org/project/metatag/issues/3629728
 *
 * @group metatag
 */
class MetatagLabelTranslationTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'language',
    'locale',
    'token',
    'metatag',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installSchema('locale', ['locales_source', 'locales_target', 'locales_location', 'locale_file']);
    $this->installConfig(['language', 'locale']);
    ConfigurableLanguage::createFromLangcode('es')->save();
    $storage = $this->container->get('locale.storage');
    foreach (['Basic tags' => 'Tags básicos', 'Page title' => 'Título de la página'] as $source => $translation) {
      $string = $storage->createString(['source' => $source, 'context' => ''])->save();
      $storage->createTranslation(['lid' => $string->lid, 'language' => 'es', 'translation' => $translation])->save();
    }
  }

  /**
   * Labels rendered in one language are not reused in another one.
   */
  public function testLabelsFollowLanguageSwitch(): void {
    $manager = $this->container->get('metatag.manager');
    $this->assertSame('Basic tags', $manager->sortedGroups()['basic']['label']);
    $this->assertSame('Page title', $manager->sortedTags()['title']['label']);

    $this->switchLanguage('es');
    $this->assertSame('Tags básicos', $manager->sortedGroups()['basic']['label']);
    $this->assertSame('Título de la página', $manager->sortedTags()['title']['label']);
  }

  /**
   * Switches the current interface language within the request.
   *
   * @param string $langcode
   *   The language code to switch to.
   */
  protected function switchLanguage(string $langcode): void {
    $language_manager = $this->container->get('language_manager');
    $this->container->get('language.default')->set($language_manager->getLanguage($langcode));
    $language_manager->reset();
    $this->container->get('string_translation')->setDefaultLangcode($langcode);
  }

}
