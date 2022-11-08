<?php

namespace Drupal\Tests\simple_oauth\Functional;

use Drupal\consumers\Entity\Consumer;
use Drupal\Core\Url;
use Drupal\Tests\BrowserTestBase;

/**
 * The auth code test.
 *
 * @group simple_oauth
 */
class AuthEndpointFunctionalTest extends BrowserTestBase {

  use RequestHelperTrait;
  use SimpleOauthTestTrait;

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['simple_oauth'];

  /**
   * The client.
   *
   * @var \Drupal\consumers\Entity\ConsumerInterface
   */
  protected $client;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->authorizeUrl = Url::fromRoute('oauth2_token.authorize');
    $this->client = Consumer::create([
      'owner_id' => '',
      'label' => $this->getRandomGenerator()->name(),
      'client_id' => $this->getRandomGenerator()->string(),
      'secret' => '',
      'confidential' => TRUE,
      'third_party' => TRUE,
    ]);
    $this->client->save();
  }

  /**
   * Test response_type parameter.
   *
   * @see https://datatracker.ietf.org/doc/html/rfc6749#section-3.1.1
   */
  public function testResponseTypeParameter(): void {
    // Test missing response_type parameter.
    $params = [
      'client_id' => $this->client->getClientId(),
    ];
    $this->drupalGet($this->authorizeUrl->toString(), [
      'query' => $params,
    ]);
    $assert_session = $this->assertSession();
    $assert_session->statusCodeEquals(400);
    $assert_session->responseContains('invalid_request');

    // Test invalid response_type parameter.
    // @see https://datatracker.ietf.org/doc/html/rfc6749#section-8.4
    $params['response_type'] = '!@#$%^&*()-+=';
    $this->drupalGet($this->authorizeUrl->toString(), [
      'query' => $params,
    ]);
    $assert_session = $this->assertSession();
    $assert_session->statusCodeEquals(400);
    $assert_session->responseContains('invalid_request');

    // Test valid response_type parameter 'code'.
    // @see https://datatracker.ietf.org/doc/html/rfc6749#section-4.1.1
    $params['response_type'] = 'code';
    $this->drupalGet($this->authorizeUrl->toString(), [
      'query' => $params,
    ]);
    $assert_session = $this->assertSession();
    $assert_session->statusCodeEquals(200);

    // Test valid response_type parameter 'token'.
    // @see https://datatracker.ietf.org/doc/html/rfc6749#section-4.2.1
    $params['response_type'] = 'token';
    $this->drupalGet($this->authorizeUrl->toString(), [
      'query' => $params,
    ]);
    $assert_session = $this->assertSession();
    $assert_session->statusCodeEquals(200);
  }

}
