<?php

namespace Drupal\Tests\simple_oauth\Unit;

use Drupal\Component\Plugin\Exception\PluginException;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Language\Language;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\simple_oauth\Plugin\Oauth2ScopeManager;
use Drupal\simple_oauth\Plugin\Oauth2ScopeManagerInterface;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\simple_oauth\Plugin\Oauth2ScopeManager
 * @group simple_oauth
 */
class Oauth2ScopeManagerTest extends UnitTestCase {

  /**
   * The tested scope plugin manager.
   *
   * @var \Drupal\simple_oauth\Plugin\Oauth2ScopeManagerInterface
   */
  protected Oauth2ScopeManagerInterface $scopeManager;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->scopeManager = $this
      ->getMockBuilder(Oauth2ScopeManager::class)
      ->disableOriginalConstructor()
      ->onlyMethods([])
      ->getMock();

    $plugin_discovery = $this->createMock('Drupal\Component\Plugin\Discovery\DiscoveryInterface');
    $factory = $this->createMock('Drupal\Component\Plugin\Factory\FactoryInterface');
    $cache_backend = $this->createMock('Drupal\Core\Cache\CacheBackendInterface');
    $module_handler = $this->createMock('Drupal\Core\Extension\ModuleHandlerInterface');
    $grant_manager = $this->createMock('Drupal\simple_oauth\Plugin\Oauth2GrantManagerInterface');
    $grant_manager->expects($this->any())
      ->method('getDefinitions')
      ->will($this->returnValue(array_flip([
        'authorization_code',
        'client_credentials',
      ])));
    $permission_handler = $this->createMock('Drupal\user\PermissionHandler');
    $permission_handler->expects($this->any())
      ->method('getPermissions')
      ->will($this->returnValue(array_flip([
        'view oauth2 scopes',
      ])));

    $property = new \ReflectionProperty(Oauth2ScopeManager::class, 'discovery');
    $property->setAccessible(TRUE);
    $property->setValue($this->scopeManager, $plugin_discovery);

    $property = new \ReflectionProperty(Oauth2ScopeManager::class, 'factory');
    $property->setAccessible(TRUE);
    $property->setValue($this->scopeManager, $factory);

    $property = new \ReflectionProperty(Oauth2ScopeManager::class, 'moduleHandler');
    $property->setAccessible(TRUE);
    $property->setValue($this->scopeManager, $module_handler);

    $property = new \ReflectionProperty(Oauth2ScopeManager::class, 'grantManager');
    $property->setAccessible(TRUE);
    $property->setValue($this->scopeManager, $grant_manager);

    $property = new \ReflectionProperty(Oauth2ScopeManager::class, 'permissionHandler');
    $property->setAccessible(TRUE);
    $property->setValue($this->scopeManager, $permission_handler);

    $language_manager = $this->createMock(LanguageManagerInterface::class);
    $language_manager->expects($this->any())
      ->method('getCurrentLanguage')
      ->will($this->returnValue(new Language(['id' => 'en'])));

    $method = new \ReflectionMethod(Oauth2ScopeManager::class, 'alterInfo');
    $method->setAccessible(TRUE);
    $method->invoke($this->scopeManager, 'oauth2_scope_info');

    $this->scopeManager->setCacheBackend($cache_backend, 'oauth2_scope:en');

    $container = new ContainerBuilder();
    $container->set('string_translation', $this->createMock(TranslationInterface::class));
    \Drupal::setContainer($container);
  }

  /**
   * Tests processDefinition().
   *
   * @covers ::processDefinition
   * @dataProvider pluginExceptionsData
   */
  public function testProcessDefinition($definition, $plugin_id): void {
    $this->expectException(PluginException::class);
    $this->scopeManager->processDefinition($definition, $plugin_id);
  }

  /**
   * Provides data for testProcessDefinition.
   *
   * @return array
   *   The plugin definitions.
   */
  public function pluginExceptionsData(): array {
    $default_grant_types = [
      'authorization_code' => [
        'status' => TRUE,
        'description' => 'Test authorization_code description',
      ],
    ];
    return [
      'required_label' => [
        'definition' => [
          'grant_types' => $default_grant_types,
          'umbrella' => TRUE,
        ],
        'plugin_id' => 'required_label',
      ],
      'required_grant_types' => [
        'definition' => [
          'label' => 'required:grant_types',
          'umbrella' => TRUE,
        ],
        'plugin_id' => 'required_grant_types',
      ],
      'required_umbrella' => [
        'definition' => [
          'label' => 'required:umbrella',
          'grant_types' => $default_grant_types,
        ],
        'plugin_id' => 'required_umbrella',
      ],
      'required_grant_type_status' => [
        'definition' => [
          'label' => 'required:grant_type:status',
          'grant_types' => [
            'authorization_code' => [
              'description' => 'Test authorization_code description',
            ],
          ],
          'umbrella' => TRUE,
        ],
        'plugin_id' => 'required_grant_type_status',
      ],
      'required_grant_type_description' => [
        'definition' => [
          'label' => 'required:grant_type:description',
          'grant_types' => [
            'authorization_code' => [
              'status' => TRUE,
            ],
          ],
          'umbrella' => TRUE,
        ],
        'plugin_id' => 'required_grant_type_description',
      ],
      'required_permission' => [
        'definition' => [
          'label' => 'required:permission',
          'grant_types' => $default_grant_types,
          'umbrella' => FALSE,
        ],
        'plugin_id' => 'required_permission',
      ],
      'undefined_permission' => [
        'definition' => [
          'label' => 'undefined:permission',
          'grant_types' => $default_grant_types,
          'umbrella' => FALSE,
          'permission' => 'undefined permission',
        ],
        'plugin_id' => 'required_permission',
      ],
      'self_parent' => [
        'definition' => [
          'label' => 'self:parent',
          'grant_types' => $default_grant_types,
          'umbrella' => FALSE,
          'permission' => 'view oauth2 scopes',
          'parent' => 'self_parent',
        ],
        'plugin_id' => 'self_parent',
      ],
    ];
  }

  /**
   * Tests validateParent().
   *
   * @covers ::validateParent
   */
  public function testValidateParent(): void {
    $default_definition = [
      'grant_types' => [
        'authorization_code' => [
          'status' => TRUE,
          'description' => 'Test authorization_code description',
        ],
      ],
      'umbrella' => FALSE,
      'permission' => 'view oauth2 scopes',
    ];
    $definitions = [
      'recursive_scope_a' => [
        'label' => 'recursive:scope:a',
        'parent' => 'recursive_scope_b',
      ] + $default_definition,
      'recursive_scope_b' => [
        'label' => 'recursive:scope:b',
        'parent' => 'recursive_scope_a',
      ] + $default_definition,
    ];
    $method = new \ReflectionMethod(Oauth2ScopeManager::class, 'validateParent');
    $method->setAccessible(TRUE);
    $this->expectException(PluginException::class);
    $method->invoke($this->scopeManager, $definitions);
  }

}
