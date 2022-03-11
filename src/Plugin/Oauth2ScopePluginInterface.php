<?php

namespace Drupal\simple_oauth\Plugin;

use Drupal\simple_oauth\Oauth2ScopeInterface;

/**
 * Defines the interface for OAuth2 Scope plugin.
 *
 * @ingroup simple_oauth
 */
interface Oauth2ScopePluginInterface extends Oauth2ScopeInterface {

  /**
   * Get the plugin id.
   *
   * @return string
   *   Returns the plugin id.
   */
  public function id(): string;

  /**
   * Get the plugin label.
   *
   * @return string
   *   Returns the plugin label.
   */
  public function label(): string;

}
