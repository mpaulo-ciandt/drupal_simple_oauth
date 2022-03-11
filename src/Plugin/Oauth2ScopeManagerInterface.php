<?php

namespace Drupal\simple_oauth\Plugin;

use Drupal\Component\Plugin\PluginManagerInterface;

/**
 * Manages discovery and instantiation of OAuth2 scope plugins.
 */
interface Oauth2ScopeManagerInterface extends PluginManagerInterface {

  /**
   * Gets all scope plugin instances.
   *
   * @param array|null $ids
   *   (optional) An array of plugin IDs, or NULL to load all plugins.
   *
   * @return array
   *   Returns array of all plugin instances.
   */
  public function getInstances(array $ids = NULL): array;

}
