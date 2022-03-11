<?php

namespace Drupal\Tests\simple_oauth\Kernel;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\KernelTests\KernelTestBase;

/**
 * Test OAuth2 scopes plugin manager.
 *
 * @group simple_oauth
 */
class Oauth2ScopePluginManagerTest extends KernelTestBase {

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
   * Tests that scope plugins are discovered correctly.
   */
  public function testDiscovery() {
    $expected_scopes = [
      'static_scope' => [
        'id' => 'static_scope',
        'label' => 'static:scope',
        'description' => 'Test static:scope description',
        'umbrella' => TRUE,
        'grant_types' => [
          'authorization_code' => [
            'status' => TRUE,
            'description' => 'Test authorization_code description',
          ],
        ],
        'class' => 'Drupal\\simple_oauth\\Plugin\\Oauth2Scope',
      ],
      'static_scope_child' => [
        'id' => 'static_scope_child',
        'label' => 'static:scope:child',
        'description' => 'Test static:scope:child description',
        'umbrella' => FALSE,
        'grant_types' => [
          'authorization_code' => [
            'status' => TRUE,
            'description' => 'Test authorization_code description',
          ],
          'client_credentials' => [
            'status' => TRUE,
            'description' => 'Test client_credentials description',
          ],
        ],
        'parent' => 'static_scope',
        'permission' => 'debug simple_oauth tokens',
        'class' => 'Drupal\\simple_oauth\\Plugin\\Oauth2Scope',
      ],
    ];

    $scopes = $this->oauth2ScopeManager->getDefinitions();
    // Test expected array keys.
    $this->assertEquals(array_keys($expected_scopes), array_keys($scopes));

    // Test expected order.
    $this->assertSame(array_keys($expected_scopes), array_keys($scopes));
  }

  /**
   * Tests that the scope plugin is translatable.
   */
  public function testTranslation() {
    $scope = $this->oauth2ScopeManager->getDefinition('static_scope');
    $expected_instance = TranslatableMarkup::class;
    foreach (['label', 'description'] as $root_property) {
      $this->assertInstanceOf($expected_instance, $scope[$root_property]);
    }
    foreach ($scope['grant_types'] as $grant_type) {
      $this->assertInstanceOf($expected_instance, $grant_type['description']);
    }
  }

}
