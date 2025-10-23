<?php

namespace Drupal\simple_oauth\Entity;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\simple_oauth\Oauth2ScopeAdapterInterface;
use Drupal\simple_oauth\Oauth2ScopeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Adapter class for the OAuth2 scope entity.
 */
class Oauth2ScopeEntityAdapter implements Oauth2ScopeAdapterInterface, ContainerInjectionInterface {

  /**
   * The scope storage.
   *
   * @var \Drupal\Core\Entity\EntityStorageInterface
   */
  protected EntityStorageInterface $scopeStorage;

  /**
   * Oauth2ScopeEntityAdapter constructor.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager service.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->scopeStorage = $entity_type_manager->getStorage('oauth2_scope');
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function load(string $id) {
    return $this->scopeStorage->load($id);
  }

  /**
   * {@inheritdoc}
   */
  public function loadMultiple(?array $ids = NULL): array {
    return $this->scopeStorage->loadMultiple($ids);
  }

  /**
   * {@inheritdoc}
   */
  public function loadByName(string $name): ?Oauth2ScopeInterface {
    $scopes = $this->scopeStorage->loadByProperties(['name' => $name]);
    return !empty($scopes) ? reset($scopes) : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function loadMultipleByNames(array $names): array {
    $entity_ids = $this->scopeStorage->getQuery()
      ->accessCheck()
      ->condition('name', $names, 'IN')
      ->execute();
    return $this->scopeStorage->loadMultiple($entity_ids);
  }

  /**
   * {@inheritdoc}
   */
  public function loadChildren(string $parent_id): array {
    $entity_ids = $this->scopeStorage->getQuery()
      ->accessCheck()
      ->condition('parent', $parent_id)
      ->execute();
    return $this->scopeStorage->loadMultiple($entity_ids);
  }

  /**
   * {@inheritdoc}
   */
  public function loadByProperties(array $properties): array {
    if (isset($properties['grant_types'])) {
      return $this->loadByPropertiesWithGrantTypes($properties);
    }

    return $this->scopeStorage->loadByProperties($properties);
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
      : $this->scopeStorage->loadByProperties($properties);

    // Unfortunately, we can't filter at the query level because grant_types
    // is stored as a complex nested structure.
    return $this->filterScopesByGrantTypes($scopes, $grant_types, $filter_grant_type);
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
