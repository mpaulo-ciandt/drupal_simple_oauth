<?php

namespace Drupal\simple_oauth\Repositories;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Flood\FloodInterface;
use Drupal\simple_oauth\Entities\UserEntity;
use Drupal\user\UserAuthInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Repositories\UserRepositoryInterface;

class UserRepository implements UserRepositoryInterface {

  /**
   * @var \Drupal\user\UserAuthInterface
   */
  protected $userAuth;

  /**
   * @var \Drupal\Core\Entity\EntityStorageInterface
   */
  protected $userStorage;

  /**
   * @var \Drupal\Core\Flood\FloodInterface
   */
  protected $flood;

  /**
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * UserRepository constructor.
   *
   * @param \Drupal\user\UserAuthInterface $user_auth
   *   The service to check the user authentication.
   */
  public function __construct(UserAuthInterface $user_auth, EntityTypeManagerInterface $entityTypeManager, FloodInterface $flood, ConfigFactoryInterface $configFactory) {
    $this->userAuth = $user_auth;
    $this->userStorage = $entityTypeManager->getStorage('user');
    $this->flood = $flood;
    $this->configFactory = $configFactory;
  }

  /**
   * {@inheritdoc}
   */
  public function getUserEntityByUserCredentials($username, $password, $grantType, ClientEntityInterface $clientEntity) {
    if ($uid = $this->userAuth->authenticate($username, $password)) {
      /** @var \Drupal\user\UserInterface $user */
      $user = $this->userStorage->load($uid);
      if ($user->isBlocked()) {
        throw OAuthServerException::accessDenied('User is blocked.');
      }
      $this->validateFlood($username);
      $user = new UserEntity();
      $user->setIdentifier($uid);

      return $user;
    }
    throw OAuthServerException::invalidCredentials();
  }

  /**
   * Validate is user or IP isn't blocked.
   *
   * Code taken from
   * \Drupal\user\Controller\UserAuthenticationController::floodControl,
   * replace once it's service.
   *
   * @param string $username
   *
   * @throws \League\OAuth2\Server\Exception\OAuthServerException
   */
  protected function validateFlood(string $username): void {
    $flood_config = $this->configFactory->get('user.flood');
    if (!$this->flood->isAllowed('user.failed_login_ip', $flood_config->get('ip_limit'), $flood_config->get('ip_window'))) {
      throw OAuthServerException::accessDenied('Access is blocked because of IP based flood prevention.');
    }

    // Don't allow login if the limit for this user has been reached.
    // Default is to allow 5 failed attempts every 6 hours.
    if (!$this->flood->isAllowed('user.http_login', $flood_config->get('user_limit'), $flood_config->get('user_window'), $username)) {
      if ($flood_config->get('uid_only')) {
        $error_message = sprintf('There have been more than %s failed login attempts for this account. It is temporarily blocked. Try again later or request a new password.', $flood_config->get('user_limit'));
      }
      else {
        $error_message = 'Too many failed login attempts from your IP address. This IP address is temporarily blocked.';
      }
      throw OAuthServerException::accessDenied($error_message);
    }
  }

}
