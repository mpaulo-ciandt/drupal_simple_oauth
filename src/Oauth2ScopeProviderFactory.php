<?php

namespace Drupal\simple_oauth;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ConfigValueException;
use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\Config\ImmutableConfig;

/**
 * OAuth2 scope provider factory.
 */
class Oauth2ScopeProviderFactory implements Oauth2ScopeProviderFactoryInterface {

  /**
   * The simple_oauth settings config.
   *
   * @var \Drupal\Core\Config\ImmutableConfig
   */
  protected ImmutableConfig $config;

  /**
   * The class resolver.
   *
   * @var \Drupal\Core\DependencyInjection\ClassResolverInterface
   */
  protected ClassResolverInterface $classResolver;

  /**
   * Constructs Oauth2ScopeProvider.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The configuration factory.
   * @param \Drupal\Core\DependencyInjection\ClassResolverInterface $class_resolver
   *   The class resolver.
   */
  public function __construct(ConfigFactoryInterface $config_factory, ClassResolverInterface $class_resolver) {
    $this->config = $config_factory->get('simple_oauth.settings');
    $this->classResolver = $class_resolver;
  }

  /**
   * {@inheritdoc}
   */
  public function get(): Oauth2ScopeAdapterInterface {
    $class = $this->config->get('scope_provider');
    $adapter = $this->classResolver->getInstanceFromDefinition($class);

    if (!$adapter instanceof Oauth2ScopeAdapterInterface) {
      throw new ConfigValueException('The "simple_oauth.settings" config did not specify a valid "scope_provider", must implement \Drupal\simple_oauth\Oauth2ScopeAdapterInterface.');
    }

    return new Oauth2ScopeProvider($adapter);
  }

}
