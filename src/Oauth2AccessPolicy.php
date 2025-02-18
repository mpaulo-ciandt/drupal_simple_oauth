<?php

declare(strict_types=1);

namespace Drupal\simple_oauth;

use Drupal\Core\Session\AccessPolicyBase;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\CalculatedPermissionsItem;
use Drupal\Core\Session\RefinableCalculatedPermissionsInterface;
use Drupal\simple_oauth\Authentication\TokenAuthUserInterface;

/**
 * Grants permissions based on OAuth2 scopes.
 */
final class Oauth2AccessPolicy extends AccessPolicyBase {

  public function __construct(protected Oauth2ScopeProviderInterface $scopeProvider) {}

  /**
   * {@inheritdoc}
   */
  public function calculatePermissions(AccountInterface $account, string $scope): RefinableCalculatedPermissionsInterface {
    $calculated_permissions = parent::calculatePermissions($account, $scope);

    if (!$account instanceof TokenAuthUserInterface) {
      return $calculated_permissions;
    }

    $token = $account->getToken();
    foreach ($token->get('scopes')->getScopes() as $oauth2_scope) {
      $calculated_permissions
        ->addItem(new CalculatedPermissionsItem($this->scopeProvider->getPermissions($oauth2_scope)))
        ->addCacheableDependency($oauth2_scope);
    }

    return $calculated_permissions;
  }

  /**
   * {@inheritdoc}
   */
  public function getPersistentCacheContexts(): array {
    return ['oauth2_scopes'];
  }

}
