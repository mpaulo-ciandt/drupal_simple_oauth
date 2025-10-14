<?php

namespace Drupal\simple_oauth\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Language\LanguageInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Returns responses for OpenID Connect Discovery routes.
 */
class OpenidConnectDiscoveryController extends ControllerBase {

  /**
   * The claim names.
   *
   * @var string[]
   */
  private $claimNames;

  /**
   * Class constructor.
   *
   * @param string[] $claim_names
   *   The names of the claims.
   */
  public function __construct(array $claim_names) {
    $this->claimNames = $claim_names;
  }

  /**
   * Creates the form.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The container.
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->getParameter('simple_oauth.openid.claims')
    );
  }

  /**
   * The OpenID Connect configuration endpoint.
   *
   * @see https://openid.net/specs/openid-connect-discovery-1_0.html#ProviderMetadata
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   A json response object.
   */
  public function configuration(): JsonResponse {
    $language_none = $this->languageManager()->getLanguage(LanguageInterface::LANGCODE_NOT_APPLICABLE);
    $data = [
      'issuer' => trim(Url::fromUri('internal:/', ['language' => $language_none, 'https' => TRUE])->setAbsolute()->toString(), '/'),
      'authorization_endpoint' => Url::fromRoute('oauth2_token.authorize')->setAbsolute()->toString(),
      'token_endpoint' => Url::fromRoute('oauth2_token.token')->setAbsolute()->toString(),
      'userinfo_endpoint' => Url::fromRoute('simple_oauth.userinfo')->setAbsolute()->toString(),
      'jwks_uri' => Url::fromRoute('simple_oauth.jwks')->setAbsolute()->toString(),
      'response_types_supported' => ['code', 'id_token', 'token id_token'],
      'subject_types_supported' => ['pairwise', 'public'],
      'id_token_signing_alg_values_supported' => ['RS256'],
      'scopes_supported' => ['openid', 'profile', 'email'],
      'claims_supported' => $this->claimNames,
    ];

    $this->moduleHandler()
      ->alter('simple_oauth_openid_connect_discovery', $data);
    return new JsonResponse($data);
  }

}
