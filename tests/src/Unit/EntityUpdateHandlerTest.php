<?php

namespace Drupal\Tests\simple_oauth\Unit;

use Drupal\Component\EventDispatcher\Event;
use Drupal\simple_oauth\EntityUpdateHookHandler;
use Drupal\simple_oauth\Event\UserUpdateTokenInvalidationEvent;
use Drupal\simple_oauth\ExpiredCollectorInterface;
use Drupal\Tests\UnitTestCase;
use Drupal\user\UserInterface;
use Prophecy\Argument;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * @coversDefaultClass \Drupal\simple_oauth\EntityUpdateHookHandler
 * @group simple_oauth
 */
class EntityUpdateHandlerTest extends UnitTestCase {

  /**
   * The expired collector prophecy.
   *
   * @var \Drupal\simple_oauth\ExpiredCollectorInterface
   */
  protected $expiredCollector;

  /**
   * The entity update handler prophecy.
   *
   * @var \Drupal\simple_oauth\EntityUpdateHookHandlerInterface
   */
  protected $updateHandler;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->expiredCollector = $this->prophesize(ExpiredCollectorInterface::class);
    $this->expiredCollector
      ->collectForAccount(Argument::type(UserInterface::class), Argument::type('bool'))
      ->willReturn([]);

    $event_dispatcher = $this->prophesize(EventDispatcherInterface::class);
    $event_dispatcher
      ->dispatch(Argument::type(UserUpdateTokenInvalidationEvent::class))
      ->willReturn(new Event());

    $this->updateHandler = new EntityUpdateHookHandler(
      $this->expiredCollector->reveal(),
      $event_dispatcher->reveal()
    );
  }

  /**
   * Tokens should be invalidated when user roles change.
   *
   * @covers ::entityUpdateHandler
   */
  public function testEntityUpdateHandlerRoleChange() {
    $user = $this->prophesize(UserInterface::class);
    $user->getRoles()->willReturn(['role1']);
    $user->pass = (object) ['value' => 'password'];
    $user->isActive()->willReturn(TRUE);

    $user_original = $this->prophesize(UserInterface::class);
    $user_original->getRoles()->willReturn(['role1', 'role2']);
    $user_original->pass = (object) ['value' => 'password'];
    $user_original->isActive()->willReturn(TRUE);
    $user->original = $user_original->reveal();

    $this->updateHandler->handleEntityUpdate($user->reveal());
    $this->expiredCollector->deleteMultipleTokens([])->shouldBeCalled();
  }

  /**
   * Tokens should be invalidated when user password changes.
   *
   * @covers ::entityUpdateHandler
   */
  public function testEntityUpdateHandlerPasswordChange() {
    $user = $this->prophesize(UserInterface::class);
    $user->getRoles()->willReturn(['role1']);
    $user->pass = (object) ['value' => 'new_password'];
    $user->isActive()->willReturn(TRUE);

    $user_original = $this->prophesize(UserInterface::class);
    $user_original->getRoles()->willReturn(['role1']);
    $user_original->pass = (object) ['value' => 'password'];
    $user_original->isActive()->willReturn(TRUE);
    $user->original = $user_original->reveal();

    $this->updateHandler->handleEntityUpdate($user->reveal());
    $this->expiredCollector->deleteMultipleTokens([])->shouldBeCalled();
  }

  /**
   * Tokens should be invalidated when user status changes.
   *
   * @covers ::entityUpdateHandler
   */
  public function testEntityUpdateHandlerStatusChange() {
    $user = $this->prophesize(UserInterface::class);
    $user->getRoles()->willReturn(['role1']);
    $user->pass = (object) ['value' => 'password'];
    $user->isActive()->willReturn(FALSE);

    $user_original = $this->prophesize(UserInterface::class);
    $user_original->getRoles()->willReturn(['role1']);
    $user_original->pass = (object) ['value' => 'password'];
    $user_original->isActive()->willReturn(TRUE);
    $user->original = $user_original->reveal();

    $this->updateHandler->handleEntityUpdate($user->reveal());
    $this->expiredCollector->deleteMultipleTokens([])->shouldBeCalled();
  }

  /**
   * Tokens should be invalidated when user roles, status and pass are same.
   *
   * @covers ::entityUpdateHandler
   */
  public function testEntityUpdateHandlerNoChange() {
    $user = $this->prophesize(UserInterface::class);
    $user->getRoles()->willReturn(['role1']);
    $user->pass = (object) ['value' => 'password'];
    $user->isActive()->willReturn(TRUE);

    $user_original = $this->prophesize(UserInterface::class);
    $user_original->getRoles()->willReturn(['role1']);
    $user_original->pass = (object) ['value' => 'password'];
    $user_original->isActive()->willReturn(TRUE);
    $user->original = $user_original->reveal();

    $this->updateHandler->handleEntityUpdate($user->reveal());
    $this->expiredCollector->deleteMultipleTokens([])->shouldBeCalled();
  }

}
