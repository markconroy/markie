<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\FunctionalJavascript;

use Drupal\FunctionalJavascriptTests\WebDriverTestBase;
use Drupal\Tests\field_validation\Traits\FieldValidationTestTrait;

/**
 * Base class for field_validation browser tests that take screenshots.
 *
 * Screenshots are written as compressed JPEGs to
 * sites/default/files/simpletest/screenshots/field_validation/<TestClass>/,
 * which GitLab CI keeps as a job artifact.
 */
abstract class FieldValidationWebDriverTestBase extends WebDriverTestBase {

  use FieldValidationTestTrait;

  /**
   * The JPEG quality used for screenshots (0-100).
   */
  protected const SCREENSHOT_QUALITY = 70;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['block', 'node', 'field', 'field_validation'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'default_admin';

  /**
   * Counter used to keep screenshots of one test in order.
   */
  protected int $screenshotCounter = 0;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    // Drupal 10 has no default_admin theme.
    $core = dirname((new \ReflectionClass(\Drupal::class))->getFileName(), 2);
    if (!is_dir($core . '/themes/default_admin')) {
      $this->defaultTheme = 'claro';
    }
    parent::setUp();
    $this->getSession()->resizeWindow(1280, 1024);
  }

  /**
   * Saves a JPEG screenshot of the current page.
   *
   * @param string $label
   *   A short, file name safe description of the page state.
   */
  protected function takeScreenshot(string $label): void {
    $directory = $this->root . '/sites/default/files/simpletest/screenshots/field_validation/' . (new \ReflectionClass($this))->getShortName();
    if (!is_dir($directory) && !@mkdir($directory, 0775, TRUE) && !is_dir($directory)) {
      throw new \RuntimeException(sprintf('Unable to create directory: %s', $directory));
    }
    $base_name = sprintf('%s/%s_%02d_%s', $directory, $this->name(), ++$this->screenshotCounter, preg_replace('/[^a-z0-9_-]+/i', '_', $label));

    $png = $this->getSession()->getScreenshot();
    $source = function_exists('imagecreatefromstring') ? @imagecreatefromstring($png) : FALSE;
    if ($source === FALSE) {
      // GD is not available: keep the uncompressed PNG.
      file_put_contents($base_name . '.png', $png);
      return;
    }
    // Flatten onto white, since JPEG has no alpha channel.
    $width = imagesx($source);
    $height = imagesy($source);
    $jpeg = imagecreatetruecolor($width, $height);
    imagefill($jpeg, 0, 0, imagecolorallocate($jpeg, 255, 255, 255));
    imagecopy($jpeg, $source, 0, 0, 0, 0, $width, $height);
    imagejpeg($jpeg, $base_name . '.jpg', static::SCREENSHOT_QUALITY);
  }

  /**
   * Waits for text to appear on the page, e.g. after a form submission.
   *
   * A screenshot is saved when the text does not appear.
   *
   * @param string $text
   *   The text to wait for.
   */
  protected function assertWaitForText(string $text): void {
    if (!$this->assertSession()->waitForText($text)) {
      $this->takeScreenshot('missing_text');
      $this->fail(sprintf('The text "%s" did not appear on %s.', $text, $this->getSession()->getCurrentUrl()));
    }
  }

}
