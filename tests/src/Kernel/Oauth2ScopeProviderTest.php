<?php

namespace Drupal\Tests\simple_oauth\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\simple_oauth\Entity\Oauth2Scope as Oauth2ScopeEntity;
use Drupal\simple_oauth\Entity\Oauth2ScopeEntityAdapter;
use Drupal\simple_oauth\Plugin\Oauth2Scope as Oauth2ScopePlugin;
use Drupal\simple_oauth\Plugin\Oauth2ScopePluginAdapter;

/**
 * Tests OAuth2 Scope provider.
 *
 * @group simple_oauth
 */
class Oauth2ScopeProviderTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'consumers',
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

    $this->installSchema('system', ['sequences']);
    $this->installEntitySchema('oauth2_scope');
    $this->installEntitySchema('consumer');
    $this->installConfig(['simple_oauth']);

    Oauth2ScopeEntity::create([
      'id' => 'dynamic_scope',
      'label' => 'dynamic:scope',
      'description' => 'Dynamic scope description',
      'grant_types' => [
        'authorization_code' => [
          'status' => TRUE,
          'description' => 'Test authorization_code description',
        ],
      ],
      'umbrella' => TRUE,
    ])->save();
    Oauth2ScopeEntity::create([
      'id' => 'dynamic_scope_child',
      'label' => 'dynamic:scope:child',
      'description' => 'Dynamic scope child description',
      'grant_types' => [
        'authorization_code' => [
          'status' => TRUE,
          'description' => 'Test authorization_code description',
        ],
      ],
      'umbrella' => FALSE,
      'parent' => 'dynamic_scope_test',
      'permission' => 'view own simple_oauth entities',
    ])->save();
  }

  /**
   * Tests entity/dynamic scope provider.
   */
  public function testDynamicScopeProvider() {
    $this->testScopeProvider(
      Oauth2ScopeEntityAdapter::class,
      Oauth2ScopeEntity::class,
      [
        'dynamic_scope',
        'dynamic_scope_child',
      ]
    );
  }

  /**
   * Test plugin/static scope provider.
   */
  public function testStaticScopeProvider() {
    $this->testScopeProvider(
      Oauth2ScopePluginAdapter::class,
      Oauth2ScopePlugin::class,
      [
        'static_scope',
        'static_scope_child',
      ]
    );
  }

  /**
   * Test loading scopes by provided scope provider arguments.
   *
   * @param string $scope_provider
   *   The OAuth2 scope adapter class.
   * @param string $scope_instance
   *   The OAuth2 scope class.
   * @param array $scope_ids
   *   The scope ids to test.
   */
  private function testScopeProvider(string $scope_provider, string $scope_instance, array $scope_ids) {
    $this->enableScopeProvider($scope_provider);
    /** @var \Drupal\simple_oauth\Oauth2ScopeAdapterInterface $scope_provider */
    $scope_provider = \Drupal::service('simple_oauth.oauth2_scope.provider');
    // Test loading a single scope.
    $scope_id = reset($scope_ids);
    $scope = $scope_provider->load($scope_id);
    $this->assertInstanceOf($scope_instance, $scope);
    // Test loading all scopes.
    $scopes = $scope_provider->loadMultiple();
    foreach ($scopes as $scope) {
      $this->assertInstanceOf($scope_instance, $scope);
    }
    // Test load multiple specific scopes.
    $scopes = $scope_provider->loadMultiple($scope_ids);
    foreach ($scopes as $scope) {
      $this->assertInstanceOf($scope_instance, $scope);
    }
  }

  /**
   * Enable the scope provider.
   *
   * @param string $scope_provider
   *   The OAuth2 scope adapter class.
   */
  private function enableScopeProvider(string $scope_provider) {
    $this->config('simple_oauth.settings')
      ->set('scope_provider', $scope_provider)
      ->save();
  }

}
