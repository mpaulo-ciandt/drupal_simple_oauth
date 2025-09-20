<?php

declare(strict_types=1);

namespace Drupal\simple_oauth\Controller;

use Drupal\Component\Serialization\Json;
use Drupal\Component\Utility\Crypt;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Flood\FloodInterface;
use Drupal\Core\Password\PasswordGeneratorInterface;
use Drupal\Core\Password\PasswordInterface;
use Drupal\simple_oauth\Service\ClientMetadataValidator;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Controller for OAuth 2.0 Dynamic Client Registration (RFC 7591).
 */
class ClientRegistrationController extends ControllerBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The password generator service.
   *
   * @var \Drupal\Core\Password\PasswordGeneratorInterface
   */
  protected PasswordGeneratorInterface $passwordGenerator;

  /**
   * The password service.
   *
   * @var \Drupal\Core\Password\PasswordInterface
   */
  protected PasswordInterface $password;

  /**
   * The client metadata validator.
   *
   * @var \Drupal\simple_oauth\Service\ClientMetadataValidator
   */
  protected ClientMetadataValidator $metadataValidator;

  /**
   * The flood service.
   *
   * @var \Drupal\Core\Flood\FloodInterface
   */
  protected FloodInterface $flood;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The logger.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected LoggerInterface $logger;

  /**
   * Constructs a new ClientRegistrationController.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Password\PasswordGeneratorInterface $password_generator
   *   The password generator service.
   * @param \Drupal\Core\Password\PasswordInterface $password
   *   The password service.
   * @param \Drupal\simple_oauth\Service\ClientMetadataValidator $metadata_validator
   *   The client metadata validator.
   * @param \Drupal\Core\Flood\FloodInterface $flood
   *   The flood service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    PasswordGeneratorInterface $password_generator,
    PasswordInterface $password,
    ClientMetadataValidator $metadata_validator,
    FloodInterface $flood,
    ConfigFactoryInterface $config_factory
  ) {
    $this->entityTypeManager = $entity_type_manager;
    $this->passwordGenerator = $password_generator;
    $this->password = $password;
    $this->metadataValidator = $metadata_validator;
    $this->flood = $flood;
    $this->configFactory = $config_factory;
    $this->logger = $this->getLogger('simple_oauth');
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('password_generator'),
      $container->get('password'),
      $container->get('simple_oauth.client_metadata_validator'),
      $container->get('flood'),
      $container->get('config.factory')
    );
  }

  /**
   * Handles dynamic client registration requests.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   The registration response.
   *
   * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
   *   If registration is disabled or access is denied.
   * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
   *   If the request is malformed.
   * @throws \Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException
   *   If rate limit is exceeded.
   */
  public function register(Request $request): JsonResponse {
    $config = $this->configFactory->get('simple_oauth.settings');

    // Check if dynamic registration is enabled.
    if (!$config->get('enable_dynamic_registration')) {
      throw new AccessDeniedHttpException('Dynamic client registration is disabled');
    }

    // Check rate limiting (5 attempts per hour by default).
    $ip = $request->getClientIp();
    $flood_identifier = 'simple_oauth.client_registration:' . $ip;
    // Allow 5 registration attempts per hour.
    if (!$this->flood->isAllowed($flood_identifier, 5, 3600)) {
      throw new TooManyRequestsHttpException(3600, 'Too many registration attempts. Please try again later.');
    }

    // Parse request body.
    $content = $request->getContent();
    if (empty($content)) {
      return $this->errorResponse('invalid_request', 'Request body is required');
    }

    try {
      $metadata = Json::decode($content);
    }
    catch (\Exception $e) {
      return $this->errorResponse('invalid_request', 'Invalid JSON in request body');
    }


    // Validate client metadata.
    $validation = $this->metadataValidator->validate($metadata);
    if (!$validation['valid']) {
      return $this->errorResponse('invalid_client_metadata', $validation['error']);
    }

    // Generate client credentials using same method as ConsumerForm.
    $client_id = Crypt::randomBytesBase64();
    $client_secret = NULL;
    $is_confidential = !($metadata['token_endpoint_auth_method'] ?? 'client_secret_basic') === 'none';

    if ($is_confidential) {
      $client_secret = $this->passwordGenerator->generate(32);
    }

    try {
      // Create Consumer entity.
      $consumer_storage = $this->entityTypeManager->getStorage('consumer');

      $consumer_values = [
        'client_id' => $client_id,
        'label' => $metadata['client_name'] ?? 'Dynamic Client ' . time(),
        'description' => $metadata['client_description'] ?? NULL,
        'confidential' => $is_confidential,
        'grant_types' => $metadata['grant_types'] ?? ['authorization_code'],
        'scopes' => $this->parseScopes($metadata['scope'] ?? ''),
        'redirect' => $metadata['redirect_uris'] ?? [],
        'access_token_expiration' => 300,
        'refresh_token_expiration' => 1209600,
        'automatic_authorization' => FALSE,
        'remember_approval' => FALSE,
        'third_party' => TRUE,
      ];

      // Add secret if confidential client.
      if ($client_secret) {
        $consumer_values['secret'] = $this->password->hash($client_secret);
      }


      $consumer = $consumer_storage->create($consumer_values);
      $consumer->save();

      // Register flood event.
      $this->flood->register($flood_identifier, 3600);

      // Prepare response.
      $response = [
        'client_id' => $client_id,
        'client_name' => $consumer->label(),
        'client_id_issued_at' => time(),
        'grant_types' => $consumer_values['grant_types'],
        'response_types' => $this->getResponseTypesFromGrantTypes($consumer_values['grant_types']),
        'redirect_uris' => $consumer_values['redirect'],
        'token_endpoint_auth_method' => $is_confidential ? 'client_secret_basic' : 'none',
      ];

      // Add client secret if confidential.
      if ($client_secret) {
        $response['client_secret'] = $client_secret;
        $response['client_secret_expires_at'] = 0; // Non-expiring
      }

      if (!empty($metadata['scope'])) {
        $response['scope'] = $metadata['scope'];
      }

      // Log the registration.
      $this->logger->info('Dynamic client registered: @client_id', [
        '@client_id' => $client_id,
      ]);

      return new JsonResponse($response, Response::HTTP_CREATED);
    }
    catch (\Exception $e) {
      $this->logger->error('Client registration failed: @error', [
        '@error' => $e->getMessage(),
      ]);
      return $this->errorResponse('server_error', 'An error occurred during registration');
    }
  }

  /**
   * Creates an error response according to RFC 7591.
   *
   * @param string $error
   *   The error code.
   * @param string $description
   *   The error description.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   The error response.
   */
  protected function errorResponse(string $error, string $description): JsonResponse {
    $response = [
      'error' => $error,
      'error_description' => $description,
    ];

    return new JsonResponse($response, Response::HTTP_BAD_REQUEST);
  }


  /**
   * Parses a space-delimited scope string into scope IDs.
   *
   * @param string $scope
   *   The scope string.
   *
   * @return array
   *   Array of scope entity IDs.
   */
  protected function parseScopes(string $scope): array {
    if (empty($scope)) {
      return [];
    }

    $scope_names = explode(' ', $scope);
    $scope_storage = $this->entityTypeManager->getStorage('oauth2_scope');
    $scopes = $scope_storage->loadByProperties(['name' => $scope_names]);

    return array_keys($scopes);
  }

  /**
   * Maps grant types to response types.
   *
   * @param array $grant_types
   *   The grant types.
   *
   * @return array
   *   The corresponding response types.
   */
  protected function getResponseTypesFromGrantTypes(array $grant_types): array {
    $response_types = [];

    if (in_array('authorization_code', $grant_types)) {
      $response_types[] = 'code';
    }

    if (in_array('implicit', $grant_types)) {
      $response_types[] = 'token';
      $response_types[] = 'id_token';
      $response_types[] = 'id_token token';
    }

    return array_unique($response_types);
  }

}
