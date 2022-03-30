<?php

namespace Drupal\Tests\simple_oauth\Kernel;

use Drupal\consumers\Entity\Consumer;
use Drupal\KernelTests\KernelTestBase;
use Drupal\simple_oauth\Oauth2ScopeInterface;
use Drupal\simple_oauth\Plugin\Oauth2ScopePluginAdapter;

/**
 * Tests for consumer entity.
 *
 * @group simple_oauth
 */
class ConsumerEntityTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'consumers',
    'file',
    'image',
    'options',
    'serialization',
    'system',
    'simple_oauth',
    'simple_oauth_test',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('consumer');
    $this->installEntitySchema('oauth2_token');

    // Enable static scope provider.
    $this->installConfig(['simple_oauth']);
    $this->config('simple_oauth.settings')
      ->set('scope_provider', Oauth2ScopePluginAdapter::class)
      ->save();
  }

  /**
   * Tests create operation for consumer entity.
   */
  public function testCreate() {
    $values = [
      'label' => 'test',
      'grant_types' => ['authorization_code', 'client_credentials'],
      'scopes' => ['static_scope'],
      'confidential' => TRUE,
      'pkce' => TRUE,
      'redirect' => [
        'mobile://test.com',
        'http://localhost',
      ],
      'access_token_expiration' => 600,
      'refresh_token_expiration' => 2419200,
      'automatic_authorization' => TRUE,
      'remember_approval' => FALSE,
    ];
    $consumer = Consumer::create($values);
    $consumer->save();

    $this->assertEquals($values['label'], $consumer->label());
    foreach ($values['grant_types'] as $delta => $grant_type) {
      $this->assertEquals($grant_type, $consumer->get('grant_types')->get($delta)->value);
    }
    foreach ($values['scopes'] as $delta => $scope) {
      $this->assertEquals($scope, $consumer->get('scopes')->get($delta)->scope_id);
      $this->assertInstanceOf(Oauth2ScopeInterface::class, $consumer->get('scopes')->get($delta)->getScope());
    }
    $this->assertEquals($values['confidential'], $consumer->get('confidential')->value);
    $this->assertEquals($values['pkce'], $consumer->get('pkce')->value);
    foreach ($values['redirect'] as $delta => $redirect) {
      $this->assertEquals($redirect, $consumer->get('redirect')->get($delta)->value);
    }
    $this->assertEquals($values['access_token_expiration'], $consumer->get('access_token_expiration')->value);
    $this->assertEquals($values['refresh_token_expiration'], $consumer->get('refresh_token_expiration')->value);
    $this->assertEquals($values['automatic_authorization'], $consumer->get('automatic_authorization')->value);
    $this->assertEquals($values['remember_approval'], $consumer->get('remember_approval')->value);
  }

  /**
   * Test default values for the enriched BaseFields on the consumer entity.
   */
  public function testDefaultValues() {
    $consumer = Consumer::create([
      'label' => 'test client',
      'grant_types' => ['authorization_code'],
      'redirect' => [
        'http://test',
      ],
    ]);
    $consumer->save();

    $this->assertEquals(300, $consumer->get('access_token_expiration')->value);
    $this->assertEquals(1209600, $consumer->get('refresh_token_expiration')->value);
    $this->assertEquals(FALSE, (bool) $consumer->get('automatic_authorization')->value);
    $this->assertEquals(TRUE, (bool) $consumer->get('remember_approval')->value);
    $this->assertEquals(TRUE, (bool) $consumer->get('confidential')->value);
    $this->assertEquals(FALSE, (bool) $consumer->get('pkce')->value);

    // PKCE needs to be enabled when dealing with a public client and
    // Authorization Code grant type.
    $consumer = Consumer::create([
      'label' => 'test public client',
      'grant_types' => ['authorization_code'],
      'confidential' => FALSE,
      'pkce' => FALSE,
      'redirect' => [
        'http://test',
      ],
    ]);
    $consumer->save();
    $this->assertEquals(TRUE, (bool) $consumer->get('pkce')->value);

    $consumer = Consumer::create([
      'label' => 'test public client grant type',
      'grant_types' => ['client_credentials'],
      'confidential' => FALSE,
      'redirect' => [
        'http://test',
      ],
    ]);
    $consumer->save();
    $this->assertEquals(FALSE, (bool) $consumer->get('pkce')->value);
  }

}
