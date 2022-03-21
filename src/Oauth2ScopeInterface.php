<?php

namespace Drupal\simple_oauth;

/**
 * Defines the interface for OAuth2 Scope.
 *
 * @ingroup simple_oauth
 */
interface Oauth2ScopeInterface {

  /**
   * Get the scope id.
   *
   * @return string
   *   Returns the scope id.
   */
  public function id();

  /**
   * Get the scope label.
   *
   * @return string
   *   Returns the scope label.
   */
  public function label();

  /**
   * Get the scope description.
   *
   * @return string
   *   Returns the scope description.
   */
  public function getDescription(): string;

  /**
   * Get the grant types on the scope.
   *
   * @return array
   *   Returns the grant types.
   */
  public function getGrantTypes(): array;

  /**
   * Is an umbrella scope.
   *
   * @return bool
   *   Returns true/false.
   */
  public function isUmbrella(): bool;

  /**
   * Get the parent scope.
   *
   * @return string|null
   *   Returns the parent scope.
   */
  public function getParent(): ?string;

  /**
   * Get the referenced permission.
   *
   * @return string|null
   *   Returns the permission.
   */
  public function getPermission(): ?string;

}
