<?php

declare(strict_types=1);

namespace Drupal\Tests\field_validation\Functional;

use Drupal\Component\Serialization\Json;
use Drupal\Core\Url;
use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\field_validation\Traits\FieldValidationTestTrait;
use Drupal\user\UserInterface;
use GuzzleHttp\RequestOptions;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Http\Message\ResponseInterface;

/**
 * Tests that a constraint rule is enforced through JSON:API.
 *
 * Uses the same rule as
 * \Drupal\Tests\field_validation\FunctionalJavascript\ConstraintNodeFormTest.
 *
 * @group field_validation
 */
#[Group('field_validation')]
#[RunTestsInSeparateProcesses]
class ConstraintJsonApiTest extends BrowserTestBase {

  use FieldValidationTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'basic_auth',
    'field',
    'field_validation',
    'jsonapi',
    'node',
    'serialization',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * The user making the requests.
   */
  protected UserInterface $apiUser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->config('jsonapi.settings')->set('read_only', FALSE)->save();
    $this->createArticleWithTextField();
    // JSON:API builds a route per bundle; add the new article bundle's routes.
    $this->container->get('router.builder')->rebuild();
    $this->apiUser = $this->drupalCreateUser([
      'access content',
      'create article content',
      'edit own article content',
    ]);
  }

  /**
   * Tests creating and updating a node in "default" mode.
   */
  public function testDefaultMode(): void {
    $this->createLengthRule('default');
    $this->assertLengthRuleEnforced();
  }

  /**
   * Tests creating and updating a node in "direct" mode.
   */
  public function testDirectMode(): void {
    $this->createLengthRule('direct');
    $this->assertLengthRuleEnforced();
  }

  /**
   * Posts and patches invalid and valid values and checks the responses.
   */
  protected function assertLengthRuleEnforced(): void {
    $collection_url = Url::fromUri('base:/jsonapi/node/article');

    $response = $this->request('POST', $collection_url, ['title' => 'Length test', 'field_text' => 'ab']);
    $this->assertViolation($response, 'The text is too short.');

    $response = $this->request('POST', $collection_url, ['title' => 'Length test', 'field_text' => 'abcdefghijklmnop']);
    $this->assertViolation($response, 'The text is too long.');

    $response = $this->request('POST', $collection_url, ['title' => 'Length test', 'field_text' => 'just right']);
    $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());
    $document = Json::decode((string) $response->getBody());
    $this->assertSame('just right', $document['data']['attributes']['field_text']);
    $uuid = $document['data']['id'];

    $individual_url = Url::fromUri("base:/jsonapi/node/article/$uuid");
    $response = $this->request('PATCH', $individual_url, ['field_text' => 'x'], $uuid);
    $this->assertViolation($response, 'The text is too short.');

    $response = $this->request('PATCH', $individual_url, ['field_text' => 'still fine'], $uuid);
    $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

    $node = $this->container->get('entity.repository')->loadEntityByUuid('node', $uuid);
    $this->assertSame('still fine', $node->get('field_text')->value);
  }

  /**
   * Sends a JSON:API request for an article as the API user.
   *
   * @param string $method
   *   The HTTP method.
   * @param \Drupal\Core\Url $url
   *   The URL to request.
   * @param array $attributes
   *   The node attributes to send.
   * @param string|null $uuid
   *   (optional) The node UUID, for a PATCH.
   *
   * @return \Psr\Http\Message\ResponseInterface
   *   The response.
   */
  protected function request(string $method, Url $url, array $attributes, ?string $uuid = NULL): ResponseInterface {
    $data = ['type' => 'node--article', 'attributes' => $attributes];
    if ($uuid !== NULL) {
      $data['id'] = $uuid;
    }
    return $this->getHttpClient()->request($method, $url->setAbsolute()->toString(), [
      RequestOptions::HTTP_ERRORS => FALSE,
      RequestOptions::HEADERS => [
        'Accept' => 'application/vnd.api+json',
        'Content-Type' => 'application/vnd.api+json',
      ],
      RequestOptions::AUTH => [$this->apiUser->getAccountName(), $this->apiUser->passRaw],
      RequestOptions::BODY => Json::encode(['data' => $data]),
    ]);
  }

  /**
   * Asserts a 422 response with a violation on field_text.
   *
   * @param \Psr\Http\Message\ResponseInterface $response
   *   The response.
   * @param string $message
   *   The expected violation message.
   */
  protected function assertViolation(ResponseInterface $response, string $message): void {
    $body = (string) $response->getBody();
    $this->assertSame(422, $response->getStatusCode(), $body);
    $errors = Json::decode($body)['errors'];
    $this->assertCount(1, $errors, $body);
    // "default" mode reports on the field, "direct" mode on the property.
    $this->assertMatchesRegularExpression('/^field_text(\.0\.value)?: ' . preg_quote($message, '/') . '$/', $errors[0]['detail']);
    $this->assertStringStartsWith('/data/attributes/field_text', $errors[0]['source']['pointer']);
  }

}
