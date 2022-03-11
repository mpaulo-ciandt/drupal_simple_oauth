<?php

namespace Drupal\simple_oauth\Plugin\Menu;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Menu\MenuLinkDefault;
use Drupal\Core\Menu\StaticMenuLinkOverridesInterface;
use Drupal\simple_oauth\Entity\Oauth2ScopeEntityAdapter;
use Drupal\simple_oauth\Plugin\Oauth2ScopePluginAdapter;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * A dynamic menu link for the OAuth2 scopes.
 */
class Oauth2ScopeMenuLink extends MenuLinkDefault {

  /**
   * The simple_oauth settings config.
   *
   * @var \Drupal\Core\Config\ImmutableConfig
   */
  protected $config;

  /**
   * Constructs a new Oauth2ScopeMenuLink.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Menu\StaticMenuLinkOverridesInterface $static_override
   *   The static override storage.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The configuration factory.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, StaticMenuLinkOverridesInterface $static_override, ConfigFactoryInterface $config_factory) {
    parent::__construct($configuration, $plugin_id, $plugin_definition, $static_override);

    $this->config = $config_factory->get('simple_oauth.settings');
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('menu_link.static.overrides'),
      $container->get('config.factory')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getTitle() {
    $scope_provider = $this->config->get('scope_provider');
    $active_str = '';

    if (
      ($this->pluginDefinition['id'] === 'oauth2_scope.static.collection' && $scope_provider === Oauth2ScopePluginAdapter::class) ||
      ($this->pluginDefinition['id'] === 'oauth2_scope.dynamic.collection' && $scope_provider === Oauth2ScopeEntityAdapter::class)
    ) {
      $active_str = ' (active)';
    }

    return $this->pluginDefinition['title'] . $active_str;
  }

}
