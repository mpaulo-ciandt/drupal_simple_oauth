<?php

namespace Drupal\simple_oauth;

/**
 * Adapter interface for the OAuth2 scope.
 */
interface Oauth2ScopeAdapterInterface {

  /**
   * Load scope by id.
   *
   * @param string $id
   *   The scope id.
   *
   * @return \Drupal\simple_oauth\Oauth2ScopeInterface|null
   *   Returns the OAuth 2 scope.
   */
  public function load(string $id);

  /**
   * Load multiple scopes.
   *
   * @param array|null $ids
   *   (optional) An array of scope IDs, or NULL to load all scopes.
   *
   * @return \Drupal\simple_oauth\Oauth2ScopeInterface[]
   *   Return scopes in an array.
   */
  public function loadMultiple(array $ids = NULL): array;

}
