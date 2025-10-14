<?php

namespace Drupal\Tests\simple_oauth\Kernel;

use Drupal\consumers\Entity\Consumer;
use Drupal\KernelTests\KernelTestBase;
use Drupal\simple_oauth\Entity\Oauth2Token;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;

/**
 * Kernel test for the token expiry trigger handler.
 *
 * @coversDefaultClass \Drupal\simple_oauth\TokenExpiryTriggerHandler
 * @group simple_oauth
 */
class TokenExpiryTriggerHandlerTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'consumers',
    'file',
    'image',
    'serialization',
    'simple_oauth',
    'simple_oauth_test',
    'system',
    'user',
    'options',
  ];

  /**
   * First test user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $testUser;

  /**
   * Second test user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $testUser2;

  /**
   * Test consumer/client.
   *
   * @var \Drupal\consumers\Entity\Consumer
   */
  protected $client;

  /**
   * Expired collector service.
   *
   * @var \Drupal\simple_oauth\ExpiredCollector
   */
  protected $expiredCollector;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installConfig(['simple_oauth']);
    $this->installSchema('user', ['users_data']);
    $this->installEntitySchema('user');
    $this->installEntitySchema('user_role');
    $this->installEntitySchema('consumer');
    $this->installEntitySchema('oauth2_token');
    $this->installEntitySchema('file');

    Role::create([
      'id' => 'role1',
      'label' => $this->randomString(5),
    ])->save();
    Role::create([
      'id' => 'role2',
      'label' => $this->randomString(5),
    ])->save();

    $this->testUser = User::create([
      'name' => $this->randomString(5),
      'pass' => $this->randomString(5),
      'status' => 1,
    ]);
    $this->testUser->addRole('role1');
    $this->testUser->save();

    $this->testUser2 = User::create([
      'name' => $this->randomString(5),
      'pass' => $this->randomString(5),
      'status' => 1,
    ]);
    $this->testUser2->addRole('role2');
    $this->testUser2->save();

    $this->client = Consumer::create([
      'label' => $this->randomString(5),
      'client_id' => $this->randomString(5),
    ]);
    $this->client->save();
    Oauth2Token::create([
      'bundle' => 'access_token',
      'auth_user_id' => $this->testUser->id(),
      'client' => $this->client->id(),
      'value' => $this->randomString(10),
    ])->save();
    Oauth2Token::create([
      'bundle' => 'refresh_token',
      'auth_user_id' => $this->testUser->id(),
      'client' => $this->client->id(),
      'value' => $this->randomString(10),
    ])->save();
    Oauth2Token::create([
      'bundle' => 'access_token',
      'auth_user_id' => $this->testUser2->id(),
      'client' => $this->client->id(),
      'value' => $this->randomString(10),
    ])->save();
    Oauth2Token::create([
      'bundle' => 'refresh_token',
      'auth_user_id' => $this->testUser2->id(),
      'client' => $this->client->id(),
      'value' => $this->randomString(10),
    ])->save();

    $this->expiredCollector = $this->container->get('simple_oauth.expired_collector');
  }

  /**
   * Check tokens invalidation when a user update occurs.
   */
  public function testDefaultSettingsOnUserUpdate() {
    $this->testUser->save();
    $this->assertEmpty($this->expiredCollector->collectForAccount($this->testUser));
    $this->assertNotEmpty($this->expiredCollector->collectForAccount($this->testUser2));

    $this->testUser2->save();
    $this->assertEmpty($this->expiredCollector->collectForAccount($this->testUser2));

    $this->client->save();
    $this->assertEmpty($this->expiredCollector->collectForClient($this->client));
  }

  /**
   * Check tokens invalidation when a consumer update occurs.
   */
  public function testDefaultSettingsOnConsumerUpdate() {
    $this->client->save();
    $this->assertEmpty($this->expiredCollector->collectForClient($this->client));
  }

  /**
   * Check tokens invalidation when a user update occurs.
   */
  public function testOnUserUpdate() {
    $settings = $this->config('simple_oauth.settings');
    $settings->set('invalidate_tokens', ['user_update']);
    $settings->save();

    // A consumer update won't trigger a token invalidation.
    $this->client->save();
    $this->assertNotEmpty($this->expiredCollector->collectForAccount($this->testUser));

    $this->testUser->save();
    $this->assertEmpty($this->expiredCollector->collectForAccount($this->testUser));
    $this->assertNotEmpty($this->expiredCollector->collectForAccount($this->testUser2));

    $this->testUser2->save();
    $this->assertEmpty($this->expiredCollector->collectForAccount($this->testUser2));
  }

  /**
   * Check tokens invalidation when a consumer update occurs.
   */
  public function testOnConsumerUpdate() {
    $settings = $this->config('simple_oauth.settings');
    $settings->set('invalidate_tokens', ['consumer_update']);
    $settings->save();

    // A user update won't trigger a token invalidation.
    $this->testUser->save();
    $this->assertNotEmpty($this->expiredCollector->collectForAccount($this->testUser));

    $this->client->save();
    $this->assertEmpty($this->expiredCollector->collectForClient($this->client));
  }

  /**
   * Check tokens invalidation when user roles change.
   */
  public function testOnUserRoleChange() {
    $settings = $this->config('simple_oauth.settings');
    $settings->set('invalidate_tokens', ['user_roles_change']);
    $settings->save();

    // Only roles change triggers a token invalidation.
    $this->testUser->block();
    $this->testUser->setPassword($this->randomString(5));
    $this->testUser->save();
    $this->client->save();
    $this->assertNotEmpty($this->expiredCollector->collectForAccount($this->testUser));
    $this->assertNotEmpty($this->expiredCollector->collectForAccount($this->testUser2));

    $this->testUser->addRole('role2');
    $this->testUser->save();
    $this->assertEmpty($this->expiredCollector->collectForAccount($this->testUser));
    $this->assertNotEmpty($this->expiredCollector->collectForAccount($this->testUser2));

    // Same roles won't trigger token invalidation.
    $this->testUser2->addRole('role2');
    $this->testUser2->save();
    $this->assertNotEmpty($this->expiredCollector->collectForAccount($this->testUser2));
  }

  /**
   * Check tokens invalidation when user password changes.
   */
  public function testOnUserPasswordChange() {
    $settings = $this->config('simple_oauth.settings');
    $settings->set('invalidate_tokens', ['user_password_change']);
    $settings->save();

    // Only password change triggers a token invalidation.
    $this->testUser->addRole('role2');
    $this->testUser->block();
    $this->testUser->save();
    $this->client->save();
    $this->assertNotEmpty($this->expiredCollector->collectForAccount($this->testUser));
    $this->assertNotEmpty($this->expiredCollector->collectForAccount($this->testUser2));

    $this->testUser->setPassword($this->randomString(5));
    $this->testUser->save();
    $this->assertEmpty($this->expiredCollector->collectForAccount($this->testUser));
    $this->assertNotEmpty($this->expiredCollector->collectForAccount($this->testUser2));
  }

  /**
   * Check tokens invalidation when user gets blocked.
   */
  public function testOnUserBlocked() {
    $settings = $this->config('simple_oauth.settings');
    $settings->set('invalidate_tokens', ['user_blocked']);
    $settings->save();

    // Only user blocked action triggers a token invalidation.
    $this->testUser->addRole('role2');
    $this->testUser->setPassword($this->randomString(5));
    $this->testUser->save();
    $this->client->save();
    $this->assertNotEmpty($this->expiredCollector->collectForAccount($this->testUser));
    $this->assertNotEmpty($this->expiredCollector->collectForAccount($this->testUser2));

    $this->testUser->block();
    $this->testUser->save();
    $this->assertEmpty($this->expiredCollector->collectForAccount($this->testUser));
    $this->assertNotEmpty($this->expiredCollector->collectForAccount($this->testUser2));
  }

}
