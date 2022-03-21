<?php

namespace Drupal\simple_oauth\Entity\Form;

use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\simple_oauth\Plugin\Oauth2GrantManager;
use Drupal\user\PermissionHandlerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Class Scope Form.
 *
 * @ingroup simple_oauth
 */
class Oauth2ScopeForm extends EntityForm {

  /**
   * The scope entity.
   *
   * @var \Drupal\oauth2_server\ScopeInterface
   */
  protected $entity;

  /**
   * The scope storage.
   *
   * @var \Drupal\Core\Entity\EntityStorageInterface
   */
  protected EntityStorageInterface $scopeStorage;

  /**
   * The permission handler.
   *
   * @var \Drupal\user\PermissionHandlerInterface
   */
  protected PermissionHandlerInterface $permissionHandler;

  /**
   * Scope Form constructor.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\user\PermissionHandlerInterface $permission_handler
   *   The permission handler.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, PermissionHandlerInterface $permission_handler) {
    $this->scopeStorage = $entity_type_manager->getStorage('oauth2_scope');
    $this->permissionHandler = $permission_handler;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('user.permissions')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {
    /** @var \Drupal\simple_oauth\Entity\Oauth2ScopeEntityInterface $scope */
    $scope = $this->entity;

    $form['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Scope name'),
      '#default_value' => $scope->label(),
      '#size' => 30,
      '#required' => TRUE,
      '#maxlength' => 64,
      '#description' => $this->t('The name for this scope.'),
    ];
    $form['id'] = [
      '#type' => 'machine_name',
      '#default_value' => $scope->id(),
      '#required' => TRUE,
      '#disabled' => !$scope->isNew(),
      '#size' => 30,
      '#maxlength' => 64,
      '#machine_name' => [
        'exists' => [$this->scopeStorage, 'load'],
      ],
    ];
    $form['description'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Description'),
      '#default_value' => $scope->getDescription(),
      '#description' => $this->t('General description of the scope.'),
    ];

    $grant_type_options = Oauth2GrantManager::getAvailablePluginsAsOptions();
    $form['grant_types'] = [
      '#type' => 'fieldset',
      '#tree' => TRUE,
      '#required' => TRUE,
      '#title' => $this->t('Grant types'),
      '#description' => $this->t('Enable the scope for specific grant types.'),
    ];
    $grant_types = $scope->getGrantTypes();
    foreach ($grant_type_options as $grant_type_key => $grant_type_label) {
      $form['grant_types'][$grant_type_key] = [
        'status' => [
          '#type' => 'checkbox',
          '#title' => $grant_type_label,
          '#default_value' => $grant_types[$grant_type_key]['status'],
        ],
        'description' => [
          '#type' => 'textfield',
          '#title' => $this->t('Description for %grant_type', ['%grant_type' => $grant_type_label]),
          '#default_value' => $grant_types[$grant_type_key]['description'],
          '#states' => [
            'visible' => [
              ':input[name="grant_types[' . $grant_type_key . '][status]"]' => ['checked' => TRUE],
            ],
          ],
        ],
      ];
    }

    $form['umbrella'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Umbrella'),
      '#default_value' => $scope->isUmbrella(),
      '#description' => $this->t('An umbrella scope groups multiple scopes.'),
    ];
    $form['parent'] = [
      '#type' => 'select',
      '#title' => $this->t('Parent'),
      '#options' => $this->getParentOptions(),
      '#default_value' => $scope->getParent(),
      '#description' => $this->t('If a client requests the parent scope it also has any children scopes.'),
      '#empty_value' => '_none',
      '#states' => [
        'visible' => [
          '#edit-umbrella' => ['checked' => FALSE],
        ],
      ],
    ];
    $form['permission'] = [
      '#type' => 'select',
      '#title' => $this->t('Permission'),
      '#options' => $this->getPermissionOptions(),
      '#default_value' => $scope->getPermission(),
      '#description' => $this->t('Reference the scope to a permission; this leverages the resource access.'),
      '#states' => [
        'visible' => [
          '#edit-umbrella' => ['checked' => FALSE],
        ],
        'required' => [
          '#edit-umbrella' => ['checked' => FALSE],
        ],
      ],
    ];

    return parent::form($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  protected function actions(array $form, FormStateInterface $form_state) {
    $actions = parent::actions($form, $form_state);
    $actions['submit']['#value'] = $this->t('Save scope');
    return $actions;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);

    $grant_types = $form_state->getValue('grant_types');
    $enabled_grant_type = FALSE;
    foreach ($grant_types as $grant_type) {
      if ($grant_type['status']) {
        $enabled_grant_type = TRUE;
      }
    }

    if (!$enabled_grant_type) {
      $form_state->setErrorByName('grant_types', $this->t('Enabling a grant type is required.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    parent::submitForm($form, $form_state);
    $this->messenger()->addMessage($this->t('The scope configuration has been saved.'));
    $form_state->setRedirect('entity.oauth2_scope.collection');
  }

  /**
   * Get the parent scope options.
   *
   * @return array
   *   Returns the parent scope options.
   */
  protected function getParentOptions(): array {
    $options = [];
    /** @var \Drupal\simple_oauth\Entity\Oauth2ScopeEntityInterface[] $scopes */
    $scopes = $this->scopeStorage->loadMultiple();
    foreach ($scopes as $key => $scope) {
      // Exclude current scope and don't allow recursive reference.
      if (
        $this->entity->id() !== $key &&
        ($this->entity->isNew() || $this->entity->id() !== $scope->getParent())
      ) {
        $options[$key] = $scope->label();
      }
    }

    return $options;
  }

  /**
   * Get the permission options.
   *
   * @return array
   *   Returns the permission options.
   */
  protected function getPermissionOptions(): array {
    $options = [];
    foreach ($this->permissionHandler->getPermissions() as $key => $permission) {
      $provider = $permission['provider'];
      $display_name = $this->moduleHandler->getName($provider);
      $options[$display_name][$key] = strip_tags($permission['title']);
    }

    return $options;
  }

}
