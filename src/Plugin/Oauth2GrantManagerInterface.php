<?php

namespace Drupal\simple_oauth\Plugin;

use Drupal\Component\Plugin\PluginManagerInterface;
use Drupal\consumers\Entity\Consumer;

/**
 * Manages the OAuth2 grant plugins.
 */
interface Oauth2GrantManagerInterface extends PluginManagerInterface {

  /**
   * Gets the authorization server.
   *
   * @param string $grant_type
   *   The grant type used as plugin ID.
   * @param \Drupal\consumers\Entity\Consumer|null $client
   *   The consumer entity. May be NULL for BC.
   *
   * @throws \League\OAuth2\Server\Exception\OAuthServerException
   *   When the grant cannot be found.
   *
   * @return \League\OAuth2\Server\AuthorizationServer
   *   The authorization server.
   */
  public function getAuthorizationServer($grant_type, Consumer $client = NULL);

  /**
   * Gets all grant type plugin instances.
   *
   * @param array|null $ids
   *   (optional) An array of plugin IDs, or NULL to load all plugins.
   *
   * @return \Drupal\simple_oauth\Plugin\Oauth2GrantInterface[]
   *   Returns array of all plugin instances.
   */
  public function getInstances(array $ids = NULL): array;

}
