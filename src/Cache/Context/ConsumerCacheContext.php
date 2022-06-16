<?php

namespace Drupal\simple_oauth\Cache\Context;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\Context\CacheContextInterface;
use Drupal\Core\Cache\Context\UserCacheContextBase;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\simple_oauth\Authentication\TokenAuthUserInterface;

/**
 * Defines the ConsumerCacheContext service, for "per consumer" caching.
 *
 * Cache context ID: 'consumer'.
 */
class ConsumerCacheContext extends UserCacheContextBase implements CacheContextInterface {

  /**
   * {@inheritdoc}
   */
  public static function getLabel() {
    return t('Consumer');
  }

  /**
   * {@inheritdoc}
   */
  public function getContext() {
    $account = $this->user;
    if ($account instanceof AccountProxyInterface) {
      $account = $account->getAccount();
    }

    if ($account instanceof TokenAuthUserInterface) {
      return $account->getConsumer()->id();
    }

    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheableMetadata() {
    return new CacheableMetadata();
  }

}
