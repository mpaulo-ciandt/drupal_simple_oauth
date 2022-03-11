<?php

namespace Drupal\simple_oauth\Plugin;

use Drupal\Component\Plugin\PluginBase;

/**
 * Default object used for OAuth2 Scope plugins.
 *
 * @see \Drupal\oauth2\Plugin\Oauth2ScopeManager
 */
class Oauth2Scope extends PluginBase implements Oauth2ScopePluginInterface {

  /**
   * {@inheritdoc}
   */
  public function id(): string {
    return $this->getPluginId();
  }

  /**
   * {@inheritdoc}
   */
  public function label(): string {
    return $this->pluginDefinition['label'];
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription(): string {
    return $this->pluginDefinition['description'];
  }

  /**
   * {@inheritdoc}
   */
  public function getGrantTypes(): array {
    return $this->pluginDefinition['grant_types'];
  }

  /**
   * {@inheritdoc}
   */
  public function isUmbrella(): bool {
    return $this->pluginDefinition['umbrella'];
  }

  /**
   * {@inheritdoc}
   */
  public function getParent(): ?string {
    $parent = $this->pluginDefinition['parent'] ?? NULL;
    return !$this->isUmbrella() ? $parent : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function getPermission(): ?string {
    return !$this->isUmbrella() ? $this->pluginDefinition['permission'] : NULL;
  }

}
