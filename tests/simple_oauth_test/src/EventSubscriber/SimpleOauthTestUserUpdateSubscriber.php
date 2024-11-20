<?php

namespace Drupal\simple_oauth_test\EventSubscriber;

use Drupal\simple_oauth\Event\UserUpdateTokenInvalidationEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Event subscriber for user update event.
 */
class SimpleOauthTestUserUpdateSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    return [
      'Drupal\simple_oauth\Event\UserUpdateTokenInvalidationEvent' => 'onUserUpdateTokenInvalidationEvent',
    ];
  }

  /**
   * Handle invalidation of tokens secondary to entity update.
   */
  public function onUserUpdateTokenInvalidationEvent(UserUpdateTokenInvalidationEvent $event) {
    if ($event->getUser()->getAccountName() === 'test_user_no_invalidation') {
      $event->setInvalidateAccessTokens(FALSE);
      $event->setInvalidateRefreshTokens(FALSE);
    }
    elseif ($event->getUser()->getAccountName() === 'test_user_change_access') {
      $event->setInvalidateAccessTokens($event->haveUserAccessCharacteristicsChanged());
      $event->setInvalidateRefreshTokens($event->haveUserAccessCharacteristicsChanged());
    }
  }

}
