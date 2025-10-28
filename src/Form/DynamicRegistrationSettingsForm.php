<?php

declare(strict_types=1);

namespace Drupal\simple_oauth\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\simple_oauth\Plugin\Oauth2GrantManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure dynamic client registration settings for Simple OAuth.
 */
class DynamicRegistrationSettingsForm extends ConfigFormBase {

  /**
   * The OAuth2 grant manager.
   *
   * @var \Drupal\simple_oauth\Plugin\Oauth2GrantManagerInterface
   */
  protected Oauth2GrantManagerInterface $grantManager;

  /**
   * Constructs a new DynamicRegistrationSettingsForm.
   *
   * @param \Drupal\simple_oauth\Plugin\Oauth2GrantManagerInterface $grant_manager
   *   The OAuth2 grant manager.
   */
  public function __construct(Oauth2GrantManagerInterface $grant_manager) {
    $this->grantManager = $grant_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('plugin.manager.oauth2_grant.processor')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'simple_oauth_dynamic_registration_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['simple_oauth.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('simple_oauth.settings');

    $form['enable_dynamic_registration'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Dynamic Client Registration'),
      '#description' => $this->t('Allow OAuth 2.0 clients to register dynamically via the /oauth/register endpoint according to RFC 7591.'),
      '#default_value' => $config->get('enable_dynamic_registration') ?? FALSE,
    ];

    $form['registration_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('Registration Settings'),
      '#open' => TRUE,
      '#states' => [
        'visible' => [
          ':input[name="enable_dynamic_registration"]' => ['checked' => TRUE],
        ],
      ],
    ];


    $grant_options = [];
    foreach ($this->grantManager->getDefinitions() as $plugin_id => $definition) {
      $grant_options[$plugin_id] = $definition['label'] ?? $plugin_id;
    }

    $form['registration_settings']['dynamic_registration_allowed_grant_types'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Allowed Grant Types'),
      '#description' => $this->t('Select which grant types dynamically registered clients can use.'),
      '#options' => $grant_options,
      '#default_value' => $config->get('dynamic_registration_allowed_grant_types') ?? [
        'authorization_code',
        'refresh_token',
        'client_credentials',
      ],
      '#required' => TRUE,
    ];


    $form['registration_info'] = [
      '#type' => 'details',
      '#title' => $this->t('Registration Endpoint Information'),
      '#open' => TRUE,
      '#states' => [
        'visible' => [
          ':input[name="enable_dynamic_registration"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['registration_info']['endpoint_url'] = [
      '#type' => 'item',
      '#title' => $this->t('Registration Endpoint URL'),
      '#markup' => '<code>' . $this->getRequest()->getSchemeAndHttpHost() . '/oauth/register</code>',
      '#description' => $this->t('Clients can POST their registration metadata to this endpoint.'),
    ];

    $form['registration_info']['discovery_url'] = [
      '#type' => 'item',
      '#title' => $this->t('OpenID Connect Discovery URL'),
      '#markup' => '<code>' . $this->getRequest()->getSchemeAndHttpHost() . '/.well-known/openid-configuration</code>',
      '#description' => $this->t('The registration endpoint is advertised in the OpenID Connect discovery document.'),
    ];

    $example_request = [
      'client_name' => 'Example Client',
      'redirect_uris' => [
        'https://example.com/callback',
      ],
      'grant_types' => [
        'authorization_code',
        'refresh_token',
      ],
      'response_types' => ['code'],
      'scope' => 'openid profile email',
      'client_uri' => 'https://example.com',
      'logo_uri' => 'https://example.com/logo.png',
      'contacts' => ['admin@example.com'],
    ];

    $form['registration_info']['example_request'] = [
      '#type' => 'details',
      '#title' => $this->t('Example Registration Request'),
      '#open' => FALSE,
    ];

    $form['registration_info']['example_request']['json'] = [
      '#type' => 'html_tag',
      '#tag' => 'pre',
      '#value' => json_encode($example_request, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
      '#attributes' => [
        'style' => 'background: #f5f5f5; padding: 10px; border-radius: 4px; overflow-x: auto;',
      ],
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $allowed_grant_types = array_filter($form_state->getValue('dynamic_registration_allowed_grant_types'));
    if ($form_state->getValue('enable_dynamic_registration') && empty($allowed_grant_types)) {
      $form_state->setErrorByName('dynamic_registration_allowed_grant_types', $this->t('At least one grant type must be allowed for dynamic registration.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->config('simple_oauth.settings');

    // Filter allowed grant types.
    $allowed_grant_types = array_values(array_filter($form_state->getValue('dynamic_registration_allowed_grant_types')));

    $config
      ->set('enable_dynamic_registration', $form_state->getValue('enable_dynamic_registration'))
      ->set('dynamic_registration_allowed_grant_types', $allowed_grant_types)
      ->save();

    parent::submitForm($form, $form_state);
  }

}
