<?php

namespace Drupal\simple_oauth\Normalizer;

use Drupal\serialization\Normalizer\NormalizerBase;
use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;

class RefreshTokenEntityNormalizer extends NormalizerBase implements TokenEntityNormalizerInterface {

  /**
   * {@inheritdoc}
   */
  public function normalize($token_entity, $format = NULL, array $context = []) {
    /** @var \League\OAuth2\Server\Entities\TokenInterface $token_entity */
    return [
      'value' => $token_entity->getIdentifier(),
      'expire' => $token_entity->getExpiryDateTime()->format('U'),
    ];
  }

  public function getSupportedTypes(?String $format = NULL): array {
    return [
      RefreshTokenEntityInterface::class => TRUE,
    ];
  }

}
