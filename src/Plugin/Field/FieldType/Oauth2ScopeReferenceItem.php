<?php

namespace Drupal\simple_oauth\Plugin\Field\FieldType;

use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\TypedData\DataDefinition;
use Drupal\Core\TypedData\OptionsProviderInterface;
use Drupal\simple_oauth\Oauth2ScopeInterface;

/**
 * Plugin implementation of the 'oauth2_scope_reference' field type.
 *
 * @FieldType(
 *   id = "oauth2_scope_reference",
 *   label = @Translation("OAuth2 scope reference"),
 *   description = @Translation("An entity field containing a oauth2_scope reference."),
 *   category = "reference",
 *   no_ui = TRUE,
 *   default_widget = "oauth2_scope_reference",
 *   list_class = "\Drupal\simple_oauth\Plugin\Field\FieldType\Oauth2ScopeReferenceItemList",
 * )
 */
class Oauth2ScopeReferenceItem extends FieldItemBase implements Oauth2ScopeReferenceItemInterface, OptionsProviderInterface {

  /**
   * {@inheritdoc}
   */
  public static function mainPropertyName() {
    return 'scope_id';
  }

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition) {
    $properties['scope_id'] = DataDefinition::create('string')
      ->setLabel(t('Scope ID'))
      ->setRequired(TRUE);

    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public static function defaultFieldSettings() {
    return [
      // When set, only show scopes enabled for this specific grant type.
      'filter_grant_type' => '',
    ] + parent::defaultFieldSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function fieldSettingsForm(array $form, FormStateInterface $form_state) {
    $element = parent::fieldSettingsForm($form, $form_state);

    $element['filter_grant_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Filter by grant type'),
      '#description' => $this->t('Optionally filter available scopes to only those enabled for a specific grant type.'),
      '#default_value' => $this->getSetting('filter_grant_type'),
      '#options' => [
        '' => $this->t('- No filter -'),
        'authorization_code' => $this->t('Authorization Code'),
        'client_credentials' => $this->t('Client Credentials'),
        'refresh_token' => $this->t('Refresh Token'),
      ],
    ];

    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition) {
    return [
      'columns' => [
        'scope_id' => [
          'description' => 'The scope id',
          'type' => 'varchar',
          'length' => 255,
        ],
      ],
      'indexes' => ['scope_id' => ['scope_id']],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty() {
    $value = $this->get('scope_id')->getValue();
    return $value === NULL || $value === '';
  }

  /**
   * {@inheritdoc}
   */
  public function getScope(): ?Oauth2ScopeInterface {
    if (empty($this->scope_id)) {
      return NULL;
    }

    /** @var \Drupal\simple_oauth\Oauth2ScopeAdapterInterface $scope_provider */
    $scope_provider = \Drupal::service('simple_oauth.oauth2_scope.provider');

    return $scope_provider->load($this->scope_id);
  }

  /**
   * {@inheritdoc}
   */
  public function getPossibleValues(?AccountInterface $account = NULL) {
    return array_keys($this->getPossibleOptions($account));
  }

  /**
   * {@inheritdoc}
   */
  public function getPossibleOptions(?AccountInterface $account = NULL) {
    /** @var \Drupal\simple_oauth\Oauth2ScopeAdapterInterface $scope_provider */
    $scope_provider = \Drupal::service('simple_oauth.oauth2_scope.provider');
    $scopes = $scope_provider->loadMultiple();

    // Filter scopes by grant type if possible.
    $scopes = $this->filterScopesByGrantType($scopes);

    // Convert scope objects to options array keyed by scope ID.
    return array_map(function (Oauth2ScopeInterface $scope) {
      return $scope->getName();
    }, $scopes);
  }

  /**
   * Filters scopes by grant type based on the parent entity and field settings.
   *
   * @param \Drupal\simple_oauth\Oauth2ScopeInterface[] $scopes
   *   The scopes to filter.
   *
   * @return \Drupal\simple_oauth\Oauth2ScopeInterface[]
   *   The filtered scopes.
   */
  protected function filterScopesByGrantType(array $scopes): array {
    // Wrap the entire filtering logic in a try-catch since getEntity()
    // may fail when the field item is used in isolation (e.g., tests).
    try {
      $entity = $this->getEntity();
      // Only filter if we have an entity with grant_types field
      // (i.e., a consumer).
      if ($entity === NULL || !$entity->hasField('grant_types')) {
        return $scopes;
      }

      $grant_types = $entity->get('grant_types')->getValue();
      $enabled_grant_types = array_column($grant_types, 'value');

      // If no grant types are enabled, return empty array.
      if (empty($enabled_grant_types)) {
        return [];
      }

      // Check if this field has a specific grant_type filter setting.
      $filter_grant_type = $this->getSetting('filter_grant_type');

      // Filter scopes based on grant type settings.
      return array_filter($scopes, function (Oauth2ScopeInterface $scope) use ($enabled_grant_types, $filter_grant_type) {
        // If a specific grant type filter is set, only include scopes
        // enabled for that grant type.
        if (!empty($filter_grant_type)) {
          // Only filter if the specified grant type is enabled on the consumer.
          if (in_array($filter_grant_type, $enabled_grant_types, TRUE)) {
            return $scope->isGrantTypeEnabled($filter_grant_type);
          }
          // If the filter grant type is not enabled on the consumer,
          // don't show any scopes.
          return FALSE;
        }

        // No specific filter set, so include scope if it's enabled for at
        // least one of the consumer's grant types.
        foreach ($enabled_grant_types as $grant_type) {
          if ($scope->isGrantTypeEnabled($grant_type)) {
            return TRUE;
          }
        }
        return FALSE;
      });
    }
    catch (\Throwable $e) {
      // If we can't get the entity or grant types, return all scopes.
      // This can happen when the field item is used in isolation (e.g., tests).
      return $scopes;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getSettableValues(?AccountInterface $account = NULL) {
    return array_keys($this->getPossibleOptions($account));
  }

  /**
   * {@inheritdoc}
   */
  public function getSettableOptions(?AccountInterface $account = NULL) {
    return $this->getPossibleOptions($account);
  }

}
