<?php

namespace Drupal\Tests\simple_oauth\Functional;

use Drupal\Core\Url;
use Drupal\Tests\BrowserTestBase;

/**
 * The OpenID Connect Discovery Tests.
 *
 * @group simple_oauth
 */
class OpenidConnectDiscoveryTest extends BrowserTestBase {

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = ['simple_oauth'];

  /**
   * Theme to enable.
   *
   * @var string
   */
  protected $defaultTheme = 'stark';

  /**
   * The HTTP client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $httpClient;

  /**
   * The well known OpenID Connect Discovery URL.
   *
   * @var string
   */
  private Url $wellKnownUrl;

  /**
   * The jwks URL.
   *
   * @var string
   */
  private Url $jwksUrl;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Set up a HTTP client that accepts relative URLs.
    $this->httpClient = $this->container
      ->get('http_client_factory')
      ->fromOptions([
        'base_uri' => $this->baseUrl,
      ]);

    $this->wellKnownUrl = Url::fromRoute('simple_oauth.openid_connect_discovery');
    $this->jwksUrl = Url::fromRoute('simple_oauth.openid_connect_discovery');
  }

  /**
   * Tests the provider metadata.
   */
  public function testProviderMetadata(): void {
    // Check availability and accessability.
    $this->drupalGet($this->wellKnownUrl);
    $this->assertSession()->statusCodeEquals(200);

    // Check availability and accessability.
    $this->drupalGet($this->jwksUrl);
    $this->assertSession()->statusCodeEquals(200);

    // Get the raw response to inspect the json.
    $response = $this->httpClient
      ->request('GET', $this->wellKnownUrl->toString());
    $json = json_decode($response->getBody(), TRUE);

    // Issuer is required.
    $this->assertArrayHasKey('issuer', $json);
    // Issuer must not be empty.
    $this->assertNotEmpty($json['issuer']);

    // Must be using https scheme.
    // $this->assertEquals('https', parse_url($json['issuer'], PHP_URL_SCHEME));
    // Query must be empty.
    $this->assertEmpty(parse_url($json['issuer'], PHP_URL_QUERY));
    // Fragment must be empty.
    $this->assertEmpty(parse_url($json['issuer'], PHP_URL_FRAGMENT));

    // Authorization endpoint is required.
    $this->assertArrayHasKey('authorization_endpoint', $json);
    $this->assertNotEmpty($json['authorization_endpoint']);

    // Token endpoint is required.
    $this->assertArrayHasKey('token_endpoint', $json);
    $this->assertNotEmpty($json['token_endpoint']);

    // Userinfo endpoint is recommended.
    $this->assertArrayHasKey('token_endpoint', $json);
    $this->assertNotEmpty($json['token_endpoint']);

    // Supported Response types is required.
    $this->assertArrayHasKey('response_types_supported', $json);
    $this->assertNotEmpty($json['response_types_supported']);
    // Dynamic OpenID Providers MUST support the code, id_token, and the token
    // id_token Response Type values.
    $this->assertContains('code', $json['response_types_supported']);
    $this->assertContains('id_token', $json['response_types_supported']);
    $this->assertContains('token id_token', $json['response_types_supported']);

    // Supported subject types is required.
    $this->assertArrayHasKey('subject_types_supported', $json);
    $this->assertContains('pairwise', $json['subject_types_supported']);
    $this->assertContains('public', $json['subject_types_supported']);

    // Supported id token signing alg values is required.
    $this->assertArrayHasKey('id_token_signing_alg_values_supported', $json);
    // The algorithm RS256 MUST be included.
    $this->assertContains('RS256', $json['id_token_signing_alg_values_supported']);

    // JWKS URI endpoint is recommended.
    $this->assertArrayHasKey('jwks_uri', $json);
    $this->assertNotEmpty($json['jwks_uri']);

    // Supported scopes is recommended.
    $this->assertArrayHasKey('scopes_supported', $json);
    // The server MUST support the openid scope value.
    $this->assertContains('openid', $json['scopes_supported']);
    // Check for default scopes.
    $this->assertContains('profile', $json['scopes_supported']);
    $this->assertContains('email', $json['scopes_supported']);

    // Supported claims is recommended.
    $this->assertArrayHasKey('claims_supported', $json);
    // Check for default claims.
    $this->assertContains('sub', $json['claims_supported']);
    $this->assertContains('name', $json['claims_supported']);
    $this->assertContains('preferred_username', $json['claims_supported']);
    $this->assertContains('email', $json['claims_supported']);
    $this->assertContains('email_verified', $json['claims_supported']);
    $this->assertContains('locale', $json['claims_supported']);
    $this->assertContains('profile', $json['claims_supported']);
    $this->assertContains('updated_at', $json['claims_supported']);
    $this->assertContains('zoneinfo', $json['claims_supported']);
  }

}
