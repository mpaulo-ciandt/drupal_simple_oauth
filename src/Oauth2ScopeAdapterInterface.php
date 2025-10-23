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
   * Load multiple scopes by id's.
   *
   * @param array|null $ids
   *   (optional) An array of scope IDs, or NULL to load all scopes.
   *
   * @return \Drupal\simple_oauth\Oauth2ScopeInterface[]
   *   An array of scope objects indexed by their ids.
   */
  public function loadMultiple(?array $ids = NULL): array;

  /**
   * Load scope by name.
   *
   * @param string $name
   *   The name of the scope.
   *
   * @return \Drupal\simple_oauth\Oauth2ScopeInterface|null
   *   Returns the OAuth 2 scope.
   */
  public function loadByName(string $name): ?Oauth2ScopeInterface;

  /**
   * Load multiple scopes by names.
   *
   * @param array $names
   *   An array of scope names.
   *
   * @return \Drupal\simple_oauth\Oauth2ScopeInterface[]
   *   An array of scope objects indexed by their ids.
   */
  public function loadMultipleByNames(array $names): array;

  /**
   * Loads all children of the associated scope.
   *
   * @param string $parent_id
   *   The parent scope id.
   *
   * @return \Drupal\simple_oauth\Oauth2ScopeInterface[]
   *   An array of scope objects indexed by their ids.
   */
  public function loadChildren(string $parent_id): array;

  /**
   * Load scopes by properties.
   *
   * @param array $properties
   *   An associative array of properties to filter by.
   *
   * @return \Drupal\simple_oauth\Oauth2ScopeInterface[]
   *   An array of scope objects indexed by their ids.
   */
  public function loadByProperties(array $properties): array;

  /**
   * Load scopes filtered by grant types.
   *
   * @param array $grant_types
   *   An array of grant type IDs to filter by. Scopes that are enabled for
   *   at least one of these grant types will be returned.
   * @param string|null $filter_grant_type
   *   (optional) A specific grant type to filter by. If provided, only scopes
   *   enabled for this specific grant type will be returned (if it's in the
   *   $grant_types array). If NULL, scopes enabled for any of the grant types
   *   will be returned.
   *
   * @return \Drupal\simple_oauth\Oauth2ScopeInterface[]
   *   An array of scope objects indexed by their ids, filtered by grant type.
   */
  public function loadByGrantTypes(array $grant_types, ?string $filter_grant_type = NULL): array;

}
