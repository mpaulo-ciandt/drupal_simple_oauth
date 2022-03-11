<?php

namespace Drupal\Tests\simple_oauth\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * Tests for OAuth2 scope plugin.
 *
 * @group simple_oauth
 */
class Oauth2ScopePluginTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'serialization',
    'simple_oauth',
    'simple_oauth_test',
    'user',
  ];

  /**
   * The OAuth2 scope manager.
   *
   * @var \Drupal\simple_oauth\Plugin\Oauth2ScopeManagerInterface
   */
  protected $oauth2ScopeManager;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->oauth2ScopeManager = $this->container->get('plugin.manager.oauth2.scope');
  }

  /**
   * Tests getter methods for the OAuth2 scope plugin.
   */
  public function testGetters() {
    $scope = $this->oauth2ScopeManager->getInstance(['id' => 'static_scope_child']);
    $expected_grant_types = [
      'authorization_code' => [
        'status' => TRUE,
        'description' => 'Test authorization_code description',
      ],
      'client_credentials' => [
        'status' => TRUE,
        'description' => 'Test client_credentials description',
      ],
    ];
    $this->assertEquals('static_scope_child', $scope->id());
    $this->assertEquals('static:scope:child', $scope->label());
    $this->assertEquals('Test static:scope:child description', $scope->getDescription());
    $this->assertEquals($expected_grant_types, $scope->getGrantTypes());
    $this->assertFalse(FALSE, $scope->isUmbrella());
    $this->assertEquals('static_scope', $scope->getParent());
    $this->assertEquals('debug simple_oauth tokens', $scope->getPermission());
  }

}
