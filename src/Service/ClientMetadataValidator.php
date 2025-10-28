<?php

declare(strict_types=1);

namespace Drupal\simple_oauth\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\simple_oauth\Plugin\Oauth2GrantManagerInterface;

/**
 * Validates client metadata for dynamic registration according to RFC 7591.
 */
class ClientMetadataValidator {

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * The OAuth2 grant manager.
   *
   * @var \Drupal\simple_oauth\Plugin\Oauth2GrantManagerInterface
   */
  protected Oauth2GrantManagerInterface $grantManager;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * Constructs a new ClientMetadataValidator.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\simple_oauth\Plugin\Oauth2GrantManagerInterface $grant_manager
   *   The OAuth2 grant manager.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(
    ConfigFactoryInterface $config_factory,
    Oauth2GrantManagerInterface $grant_manager,
    EntityTypeManagerInterface $entity_type_manager
  ) {
    $this->configFactory = $config_factory;
    $this->grantManager = $grant_manager;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Validates client metadata according to RFC 7591.
   *
   * @param array $metadata
   *   The client metadata to validate.
   *
   * @return array
   *   Array with 'valid' boolean and optional 'error' message.
   */
  public function validate(array $metadata): array {
    $config = $this->configFactory->get('simple_oauth.settings');

    // Validate redirect URIs.
    if (isset($metadata['redirect_uris'])) {
      if (!is_array($metadata['redirect_uris'])) {
        return [
          'valid' => FALSE,
          'error' => 'redirect_uris must be an array',
        ];
      }

      // Check if redirect URIs are required for the grant types.
      $grant_types = $metadata['grant_types'] ?? ['authorization_code'];
      $requires_redirect = array_intersect($grant_types, ['authorization_code', 'implicit']);

      if ($requires_redirect && empty($metadata['redirect_uris'])) {
        return [
          'valid' => FALSE,
          'error' => 'redirect_uris is required for authorization_code and implicit grant types',
        ];
      }

      // Validate each redirect URI.
      foreach ($metadata['redirect_uris'] as $uri) {
        if (!$this->validateRedirectUri($uri, $grant_types)) {
          return [
            'valid' => FALSE,
            'error' => sprintf('Invalid redirect_uri: %s', $uri),
          ];
        }
      }
    }
    elseif (isset($metadata['grant_types'])) {
      // Check if redirect URIs are required but missing.
      $grant_types = $metadata['grant_types'];
      $requires_redirect = array_intersect($grant_types, ['authorization_code', 'implicit']);

      if ($requires_redirect) {
        return [
          'valid' => FALSE,
          'error' => 'redirect_uris is required for authorization_code and implicit grant types',
        ];
      }
    }

    // Validate grant types.
    if (isset($metadata['grant_types'])) {
      if (!is_array($metadata['grant_types'])) {
        return [
          'valid' => FALSE,
          'error' => 'grant_types must be an array',
        ];
      }

      $allowed_grant_types = $config->get('dynamic_registration_allowed_grant_types')
        ?? ['authorization_code', 'refresh_token', 'client_credentials'];

      foreach ($metadata['grant_types'] as $grant_type) {
        if (!in_array($grant_type, $allowed_grant_types)) {
          return [
            'valid' => FALSE,
            'error' => sprintf('Grant type "%s" is not allowed for dynamic registration', $grant_type),
          ];
        }

        // Check if grant type plugin exists.
        if (!$this->grantManager->hasDefinition($grant_type)) {
          return [
            'valid' => FALSE,
            'error' => sprintf('Unknown grant type: %s', $grant_type),
          ];
        }
      }
    }

    // Validate response types.
    if (isset($metadata['response_types'])) {
      if (!is_array($metadata['response_types'])) {
        return [
          'valid' => FALSE,
          'error' => 'response_types must be an array',
        ];
      }

      $valid_response_types = ['code', 'token', 'id_token', 'id_token token', 'code id_token', 'code token', 'code id_token token'];
      foreach ($metadata['response_types'] as $response_type) {
        if (!in_array($response_type, $valid_response_types)) {
          return [
            'valid' => FALSE,
            'error' => sprintf('Invalid response_type: %s', $response_type),
          ];
        }
      }
    }

    // Validate client name.
    if (isset($metadata['client_name'])) {
      if (!is_string($metadata['client_name']) || strlen($metadata['client_name']) > 255) {
        return [
          'valid' => FALSE,
          'error' => 'client_name must be a string with maximum length of 255 characters',
        ];
      }
    }

    // Validate scope.
    if (isset($metadata['scope'])) {
      if (!is_string($metadata['scope'])) {
        return [
          'valid' => FALSE,
          'error' => 'scope must be a string',
        ];
      }

      $requested_scopes = explode(' ', $metadata['scope']);
      $allowed_scopes = $this->getAllowedScopes();

      foreach ($requested_scopes as $scope) {
        if (!in_array($scope, $allowed_scopes)) {
          return [
            'valid' => FALSE,
            'error' => sprintf('Scope "%s" is not allowed', $scope),
          ];
        }
      }
    }


    // Validate token endpoint auth method.
    if (isset($metadata['token_endpoint_auth_method'])) {
      $valid_methods = ['none', 'client_secret_basic', 'client_secret_post', 'client_secret_jwt', 'private_key_jwt'];
      if (!in_array($metadata['token_endpoint_auth_method'], $valid_methods)) {
        return [
          'valid' => FALSE,
          'error' => sprintf('Invalid token_endpoint_auth_method: %s', $metadata['token_endpoint_auth_method']),
        ];
      }

      // Check for required JWKS URI for JWT auth methods.
      if (in_array($metadata['token_endpoint_auth_method'], ['client_secret_jwt', 'private_key_jwt'])) {
        if (empty($metadata['jwks_uri']) && empty($metadata['jwks'])) {
          return [
            'valid' => FALSE,
            'error' => 'jwks_uri or jwks is required for JWT authentication methods',
          ];
        }
      }
    }

    // Validate application type.
    if (isset($metadata['application_type'])) {
      if (!in_array($metadata['application_type'], ['web', 'native'])) {
        return [
          'valid' => FALSE,
          'error' => 'application_type must be either "web" or "native"',
        ];
      }
    }

    return ['valid' => TRUE];
  }

  /**
   * Validates a redirect URI.
   *
   * @param string $uri
   *   The URI to validate.
   * @param array $grant_types
   *   The grant types being used.
   *
   * @return bool
   *   TRUE if valid, FALSE otherwise.
   */
  protected function validateRedirectUri(string $uri, array $grant_types): bool {
    // Use the same validation pattern as Oauth2RedirectUriValidator.
    return (bool) preg_match("
      /^
      [a-z][a-z0-9+\-\.]*:\/\/                                # Supporting various URL schemes
      (?:
        (?:[a-z0-9\-\.]|%[0-9a-f]{2})+                        # A domain name or a IPv4 address
        |(?:\[(?:[0-9a-f]{0,4}:)*(?:[0-9a-f]{0,4})\])         # or a well formed IPv6 address
      )
      (?::[0-9]+)?                                            # Server port number (optional)
      (?:[\/|\?]
        (?:[\w#!:\.\?\+=&@$'~*,;\/\(\)\[\]\-]|%[0-9a-f]{2})   # The path and query (optional)
      *)?
    $/xi", $uri);
  }

  /**
   * Gets the allowed scopes for dynamic registration.
   *
   * @return array
   *   Array of allowed scope names.
   */
  protected function getAllowedScopes(): array {
    $scope_storage = $this->entityTypeManager->getStorage('oauth2_scope');
    $scopes = $scope_storage->loadMultiple();

    $scope_names = [];
    foreach ($scopes as $scope) {
      $scope_names[] = $scope->getName();
    }

    // Add OpenID Connect standard scopes if OpenID Connect is enabled.
    $config = $this->configFactory->get('simple_oauth.settings');
    if (!$config->get('disable_openid_connect')) {
      $scope_names[] = 'openid';
      $scope_names[] = 'profile';
      $scope_names[] = 'email';
    }

    return array_unique($scope_names);
  }

}
