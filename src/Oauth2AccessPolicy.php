<?php

declare(strict_types=1);

namespace Drupal\simple_oauth;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccessPolicyBase;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\CalculatedPermissionsItem;
use Drupal\Core\Session\RefinableCalculatedPermissionsInterface;
use Drupal\simple_oauth\Authentication\TokenAuthUserInterface;

/**
 * Grants permissions based on OAuth2 scopes.
 */
final class Oauth2AccessPolicy extends AccessPolicyBase {

  public function __construct(protected Oauth2ScopeProviderInterface $scopeProvider, protected EntityTypeManagerInterface $entityTypeManager) {}

  /**
   * {@inheritdoc}
   */
  public function calculatePermissions(AccountInterface $account, string $scope): RefinableCalculatedPermissionsInterface {
    $calculated_permissions = parent::calculatePermissions($account, $scope);

    if (!$account instanceof TokenAuthUserInterface) {
      return $calculated_permissions;
    }

    $token = $account->getToken();
    $user_roles = [];
    $user_permissions = [];

    // When the 'auth_user_id' isn't available on the token (which can happen
    // with the 'client credentials' grant type):
    // has permission checks are then only performed on the scopes.
    if (!$token->get('auth_user_id')->isEmpty()) {
      $user_role_ids = $account->getSubject()->getRoles();
      /** @var \Drupal\user\RoleInterface[] $user_roles */
      $user_roles = $this->entityTypeManager->getStorage('user_role')->loadMultiple($user_role_ids);
      foreach ($user_roles as $user_role) {
        $user_permissions = array_merge($user_permissions, $user_role->getPermissions());
      }
    }

    /** @var \Drupal\simple_oauth\Oauth2ScopeInterface $oauth2_scope */
    foreach ($token->get('scopes')->getScopes() as $oauth2_scope) {
      $is_admin = FALSE;
      if ($oauth2_scope->getGranularity()?->getPluginId() === Oauth2ScopeInterface::GRANULARITY_ROLE) {
        $user_role = $user_roles[$oauth2_scope->getGranularity()->getConfiguration()['role']] ?? NULL;
        if ($user_role) {
          $is_admin = $user_role->isAdmin();
        }
      }

      $permissions = $this->scopeProvider->getPermissions($oauth2_scope);

      if (!empty($user_permissions)) {
        $permissions = array_intersect($permissions, $user_permissions);
      }

      $calculated_permissions
        ->addItem(new CalculatedPermissionsItem($permissions, $is_admin))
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
