<?php

namespace Drupal\simple_oauth_static_scope\Plugin;

use Drupal\Component\Plugin\Exception\PluginNotFoundException;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\simple_oauth\Oauth2ScopeAdapterInterface;
use Drupal\simple_oauth\Oauth2ScopeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Adapter class for the OAuth2 scope plugin.
 */
class Oauth2ScopePluginAdapter implements Oauth2ScopeAdapterInterface, ContainerInjectionInterface {

  /**
   * The scope plugin manager.
   *
   * @var \Drupal\simple_oauth_static_scope\Plugin\Oauth2ScopeManagerInterface
   */
  protected Oauth2ScopeManagerInterface $scopeManager;

  /**
   * Oauth2ScopePluginAdapter constructor.
   *
   * @param \Drupal\simple_oauth_static_scope\Plugin\Oauth2ScopeManagerInterface $oauth2_scope_manager
   *   The scope plugin manager.
   */
  public function __construct(Oauth2ScopeManagerInterface $oauth2_scope_manager) {
    $this->scopeManager = $oauth2_scope_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new static(
      $container->get('plugin.manager.oauth2_scope')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function load(string $id) {
    try {
      return $this->scopeManager->getInstance(['id' => $id]);
    }
    catch (PluginNotFoundException $e) {
      return NULL;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function loadMultiple(?array $ids = NULL): array {
    return $this->scopeManager->getInstances($ids);
  }

  /**
   * {@inheritdoc}
   */
  public function loadByName(string $name): ?Oauth2ScopeInterface {
    return $this->load($name);
  }

  /**
   * {@inheritdoc}
   */
  public function loadMultipleByNames(array $names): array {
    return $this->loadMultiple($names);
  }

  /**
   * {@inheritdoc}
   */
  public function loadChildren(string $parent_id): array {
    try {
      return $this->scopeManager->getChildrenInstances($parent_id);
    }
    catch (PluginNotFoundException $e) {
      return [];
    }
  }

  /**
   * {@inheritdoc}
   */
  public function loadByProperties(array $properties): array {
    if (isset($properties['grant_types'])) {
      return $this->loadByPropertiesWithGrantTypes($properties);
    }

    // For plugin-based scopes, we need to load all and filter in memory
    // since plugins don't have a structured query system.
    return $this->filterScopesByProperties($this->loadMultiple(), $properties);
  }

  /**
   * Loads scopes filtered by grant types and other properties.
   *
   * @param array $properties
   *   Properties array including 'grant_types' and optional
   *   'filter_grant_type'.
   *
   * @return \Drupal\simple_oauth\Oauth2ScopeInterface[]
   *   An array of scope objects indexed by their ids.
   */
  protected function loadByPropertiesWithGrantTypes(array $properties): array {
    $grant_types = $properties['grant_types'];
    $filter_grant_type = $properties['filter_grant_type'] ?? NULL;
    unset($properties['grant_types'], $properties['filter_grant_type']);

    if (empty($grant_types)) {
      return [];
    }

    $scopes = empty($properties)
      ? $this->loadMultiple()
      : $this->filterScopesByProperties($this->loadMultiple(), $properties);

    return $this->filterScopesByGrantTypes($scopes, $grant_types, $filter_grant_type);
  }

  /**
   * Filters scopes by standard properties.
   *
   * @param \Drupal\simple_oauth\Oauth2ScopeInterface[] $scopes
   *   The scopes to filter.
   * @param array $properties
   *   The properties to filter by.
   *
   * @return \Drupal\simple_oauth\Oauth2ScopeInterface[]
   *   The filtered scopes.
   */
  protected function filterScopesByProperties(array $scopes, array $properties): array {
    foreach ($properties as $property => $value) {
      $scopes = array_filter($scopes, function (Oauth2ScopeInterface $scope) use ($property, $value) {
        switch ($property) {
          case 'name':
            return $scope->getName() === $value;

          case 'parent':
            return $scope->getParent() === $value;

          case 'umbrella':
            return $scope->isUmbrella() === $value;

          default:
            // For other properties, we can't filter plugin-based scopes.
            return TRUE;
        }
      });
    }

    return $scopes;
  }

  /**
   * Filters scopes by grant types.
   *
   * @param \Drupal\simple_oauth\Oauth2ScopeInterface[] $scopes
   *   The scopes to filter.
   * @param array $grant_types
   *   An array of grant type IDs.
   * @param string|null $filter_grant_type
   *   Optional specific grant type to filter by.
   *
   * @return \Drupal\simple_oauth\Oauth2ScopeInterface[]
   *   The filtered scopes.
   */
  protected function filterScopesByGrantTypes(array $scopes, array $grant_types, ?string $filter_grant_type): array {
    return array_filter($scopes, function (Oauth2ScopeInterface $scope) use ($grant_types, $filter_grant_type) {
      if (!empty($filter_grant_type)) {
        return in_array($filter_grant_type, $grant_types, TRUE)
          && $scope->isGrantTypeEnabled($filter_grant_type);
      }

      foreach ($grant_types as $grant_type) {
        if ($scope->isGrantTypeEnabled($grant_type)) {
          return TRUE;
        }
      }
      return FALSE;
    });
  }

  /**
   * {@inheritdoc}
   */
  public function loadByGrantTypes(array $grant_types, ?string $filter_grant_type = NULL): array {
    return $this->loadByProperties([
      'grant_types' => $grant_types,
      'filter_grant_type' => $filter_grant_type,
    ]);
  }

}
