<?php

namespace Drupal\Tests\simple_oauth\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\simple_oauth\Entity\Oauth2Scope;

/**
 * Tests for OAuth2 scope entity.
 *
 * @group simple_oauth
 */
class Oauth2ScopeEntityTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'serialization',
    'system',
    'simple_oauth',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installSchema('system', ['sequences']);
    $this->installEntitySchema('oauth2_scope');
  }

  /**
   * Tests create operations for OAuth2 scope entity.
   */
  public function testCreate() {
    $values = [
      'id' => 'test',
      'label' => 'test:label',
      'description' => 'Test description',
      'grant_types' => [
        'authorization_code' => [
          'status' => TRUE,
          'description' => 'Test authorization_code description',
        ],
      ],
      'umbrella' => FALSE,
      'parent' => 'test_parent',
      'permission' => 'view own simple_oauth entities',
    ];
    /** @var \Drupal\simple_oauth\Entity\Oauth2ScopeEntityInterface $scope */
    $scope = Oauth2Scope::create($values);
    $scope->save();

    $this->assertEquals($values['id'], $scope->id());
    $this->assertEquals($values['label'], $scope->label());
    $this->assertEquals($values['description'], $scope->getDescription());
    $this->assertEquals($values['grant_types'], $scope->getGrantTypes());
    $this->assertFalse($values['umbrella'], $scope->isUmbrella());
    $this->assertEquals($values['parent'], $scope->getParent());
    $this->assertEquals($values['permission'], $scope->getPermission());
  }

}
