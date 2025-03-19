<?php

/**
 * @file
 * Hooks specific to the Simple OAuth module.
 */

/**
 * @defgroup simple_oauth Simple Oauth: Hooks
 * @{
 */

use Drupal\simple_oauth\Entities\AccessTokenEntity;
use Drupal\simple_oauth\Entities\ScopeEntity;
use Drupal\simple_oauth\Entity\Oauth2ScopeEntityInterface;
use Drupal\user\Entity\User;
use Drupal\user\UserInterface;

/**
 * Alter the private claims to prepare convert to JWT token.
 *
 * @param array $private_claims
 *   The private claims array to be altered.
 * @param \Drupal\simple_oauth\Entities\AccessTokenEntity $access_token_entity
 *   The entity for the Access token.
 *
 * @see \Drupal\simple_oauth\Entities\AccessTokenEntity::convertToJWT()
 */
function hook_simple_oauth_private_claims_alter(array &$private_claims, AccessTokenEntity $access_token_entity) {
  $user_id = $access_token_entity->getUserIdentifier();
  $user = User::load($user_id);
  $private_claims = [
    'mail' => $user->getEmail(),
    'username' => $user->getAccountName(),
  ];
}

/**
 * Allow injecting custom claims to the OpenID Connect responses.
 *
 * This will allow sites to connect their custom implementations and data model
 * to the different claims supported by OpenID Connect.
 *
 * @param array $claim_values
 *   The private claims array to be altered.
 * @param array $context
 *   Additional information relevant to the custom claims. It contains:
 *     - 'account': The TokenAuthUserInterface object decorating the user.
 *     - 'claims': The claim names to serve to the users. If you add new claims
 *       you will need to add them in your service container under the key
 *       'simple_oauth.openid.claims'.
 *
 * @see \Drupal\simple_oauth\Entities\AccessTokenEntity::convertToJWT()
 */
function hook_simple_oauth_oidc_claims_alter(array &$claim_values, array &$context) {
  $account = $context['account'];
  assert($account instanceof UserInterface);
  $value = $account->get('field_phone_number')->getValue();
  $claim_values['phone_number'] = $value[0]['value'] ?? NULL;
}

/**
 * Allow altering the set of granted scopes.
 *
 * @param array $scopes
 *   The scopes requested.
 * @param array{grantType: string, clientEntity: \League\OAuth2\Server\Entities\ClientEntityInterface, user: \Drupal\user\UserInterface|null} $context
 *   Additional information relevant to the request.
 */
function hook_simple_oauth_scopes_alter(array &$scopes, array $context): void {
  if ($scopes !== []) {
    return;
  }
  if (!$context['user'] instanceof UserInterface) {
    return;
  }

  $scopeStorage = \Drupal::entityTypeManager()
    ->getStorage('oauth2_scope');
  $scopeIds = $scopeStorage->getQuery()
    ->condition('granularity_id', 'role')
    ->condition('granularity_configuration.role', $context['user']->getRoles(), 'IN')
    ->accessCheck(FALSE)
    ->execute();

  // If no scopes (roles) are explicitly requested, include all roles assigned
  // to the user.
  $scopes = array_map(
    fn (Oauth2ScopeEntityInterface $scope) => new ScopeEntity($scope),
    $scopeStorage->loadMultiple($scopeIds),
  );
}

/**
 * @} End of "defgroup simple_oauth".
 */
