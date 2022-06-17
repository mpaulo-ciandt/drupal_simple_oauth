<?php

namespace Drupal\Tests\simple_oauth\Kernel;

use Drupal\Core\Session\AccountInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\simple_oauth\Entity\Oauth2Scope as Oauth2ScopeEntity;
use Drupal\simple_oauth\Entity\Oauth2ScopeEntityAdapter;
use Drupal\simple_oauth\Oauth2ScopeInterface;
use Drupal\simple_oauth\Plugin\Oauth2Scope as Oauth2ScopePlugin;
use Drupal\simple_oauth\Plugin\Oauth2ScopePluginAdapter;
use Drupal\user\Entity\Role;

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
    $this->installEntitySchema('user');
    $this->installConfig(['user']);

    $role = Role::load(AccountInterface::AUTHENTICATED_ROLE);
    $role->grantPermission('access content')->save();

    Oauth2ScopeEntity::create([
      'name' => 'dynamic_scope',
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
      'name' => 'dynamic_scope:child',
      'description' => 'Dynamic scope child description',
      'grant_types' => [
        'authorization_code' => [
          'status' => TRUE,
          'description' => 'Test authorization_code description',
        ],
      ],
      'umbrella' => FALSE,
      'parent' => 'dynamic_scope',
      'granularity' => Oauth2ScopeInterface::GRANULARITY_PERMISSION,
      'permission' => 'debug simple_oauth tokens',
    ])->save();
    Oauth2ScopeEntity::create([
      'name' => 'dynamic_scope:child:child',
      'description' => 'Dynamic scope child:child description',
      'grant_types' => [
        'authorization_code' => [
          'status' => TRUE,
          'description' => 'Test authorization_code description',
        ],
      ],
      'umbrella' => FALSE,
      'parent' => 'dynamic_scope_child',
      'granularity' => Oauth2ScopeInterface::GRANULARITY_PERMISSION,
      'permission' => 'access content',
    ])->save();
    Oauth2ScopeEntity::create([
      'name' => 'dynamic_scope:role',
      'description' => 'Dynamic scope dynamic_scope:role description',
      'grant_types' => [
        'authorization_code' => [
          'status' => TRUE,
          'description' => 'Test authorization_code description',
        ],
      ],
      'umbrella' => FALSE,
      'granularity' => Oauth2ScopeInterface::GRANULARITY_ROLE,
      'role' => AccountInterface::AUTHENTICATED_ROLE,
    ])->save();
    Oauth2ScopeEntity::create([
      'name' => 'dynamic_scope:role:child',
      'description' => 'Dynamic scope dynamic_scope:role:child description',
      'grant_types' => [
        'authorization_code' => [
          'status' => TRUE,
          'description' => 'Test authorization_code description',
        ],
      ],
      'umbrella' => FALSE,
      'parent' => 'dynamic_scope_role',
      'granularity' => Oauth2ScopeInterface::GRANULARITY_PERMISSION,
      'permission' => 'debug simple_oauth tokens',
    ])->save();
  }

  /**
   * Tests entity/dynamic scope provider.
   */
  public function testDynamicScopeProvider(): void {
    $this->testScopeProvider(
      Oauth2ScopeEntityAdapter::class,
      Oauth2ScopeEntity::class,
      [
        'dynamic_scope' => 'dynamic_scope',
        'dynamic_scope_child' => 'dynamic_scope:child',
        'dynamic_scope_child_child' => 'dynamic_scope:child:child',
        'dynamic_scope_role' => 'dynamic_scope:role',
        'dynamic_scope_role_child' => 'dynamic_scope:role:child',
      ]
    );
  }

  /**
   * Test plugin/static scope provider.
   */
  public function testStaticScopeProvider(): void {
    $this->testScopeProvider(
      Oauth2ScopePluginAdapter::class,
      Oauth2ScopePlugin::class,
      [
        'static_scope' => 'static_scope',
        'static_scope:child' => 'static_scope:child',
        'static_scope:child:child' => 'static_scope:child:child',
        'static_scope:role' => 'static_scope:role',
        'static_scope:role:child' => 'static_scope:role:child',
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
  private function testScopeProvider(string $scope_provider, string $scope_instance, array $scope_ids): void {
    $expected_count = 5;
    $this->enableScopeProvider($scope_provider);
    /** @var \Drupal\simple_oauth\Oauth2ScopeProvider $scope_provider */
    $scope_provider = \Drupal::service('simple_oauth.oauth2_scope.provider');
    // Test loading a single scope.
    $scope = $scope_provider->load(key($scope_ids));
    $this->assertInstanceOf($scope_instance, $scope);
    $scope = $scope_provider->loadByName(reset($scope_ids));
    $this->assertInstanceOf($scope_instance, $scope);
    // Test loading all scopes.
    $scopes = $scope_provider->loadMultiple();
    $this->assertCount($expected_count, $scopes);
    foreach ($scopes as $scope) {
      $this->assertInstanceOf($scope_instance, $scope);
    }
    // Test load multiple specific scopes.
    $scopes = $scope_provider->loadMultiple(array_keys($scope_ids));
    $this->assertCount($expected_count, $scopes);
    foreach ($scopes as $scope) {
      $this->assertInstanceOf($scope_instance, $scope);
    }
    $scopes = $scope_provider->loadMultipleByNames(array_values($scope_ids));
    $this->assertCount($expected_count, $scopes);
    foreach ($scopes as $scope) {
      $this->assertInstanceOf($scope_instance, $scope);
    }

    // Test retrieving flatten permission tree.
    $scopes_indexed = array_values($scopes);

    // The first scope is an umbrella scope.
    $permissions = $scope_provider->getFlattenPermissionTree($scopes_indexed[0]);
    $this->assertCount(2, $permissions);
    $expected_permissions = [
      'access content',
      'debug simple_oauth tokens',
    ];
    $this->assertEquals($expected_permissions, $permissions);

    // Second scope gives back its own and underlying permission.
    $permissions = $scope_provider->getFlattenPermissionTree($scopes_indexed[1]);
    $this->assertCount(2, $permissions);
    $this->assertEquals($expected_permissions, $permissions);

    // Third scope gives back its own permission.
    $permissions = $scope_provider->getFlattenPermissionTree($scopes_indexed[2]);
    $this->assertCount(1, $permissions);
    $this->assertEquals(['access content'], $permissions);

    // Fourth scope gives back permissions referenced by the associated role and
    // underlying child permission.
    $permissions = $scope_provider->getFlattenPermissionTree($scopes_indexed[3]);
    $this->assertCount(2, $permissions);
    $this->assertEquals($permissions, $permissions);

    // Fifth scope gives back its own permission.
    $permissions = $scope_provider->getFlattenPermissionTree($scopes_indexed[4]);
    $this->assertCount(1, $permissions);
    $this->assertEquals(['debug simple_oauth tokens'], $permissions);
  }

  /**
   * Enable the scope provider.
   *
   * @param string $scope_provider
   *   The OAuth2 scope adapter class.
   */
  private function enableScopeProvider(string $scope_provider): void {
    $this->config('simple_oauth.settings')
      ->set('scope_provider', $scope_provider)
      ->save();
  }

}
