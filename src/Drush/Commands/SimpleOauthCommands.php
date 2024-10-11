<?php

namespace Drupal\simple_oauth\Drush\Commands;

use Drupal\Component\DependencyInjection\ContainerInterface;
use Drupal\simple_oauth\Service\Exception\ExtensionNotLoadedException;
use Drupal\simple_oauth\Service\Exception\FilesystemValidationException;
use Drupal\simple_oauth\Service\KeyGeneratorService;
use Drush\Commands\DrushCommands;

/**
 * Drush commands for Simple OAuth.
 */
class SimpleOauthCommands extends DrushCommands {

  /**
   * The key generator.
   *
   * @var \Drupal\simple_oauth\Service\KeyGeneratorService
   */
  private KeyGeneratorService $keygen;

  /**
   * SimpleOauthCommands constructor.
   *
   * @param \Drupal\simple_oauth\Service\KeyGeneratorService $keygen
   *   The key generator service.
   */
  public function __construct(KeyGeneratorService $keygen) {
    parent::__construct();
    $this->keygen = $keygen;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new static(
      $container->get('simple_oauth.key.generator')
    );
  }

  /**
   * Generate Oauth2 Keys.
   *
   * @param string $keypath
   *   The full path or a file stream were the key files will be saved.
   *
   * @usage simple-oauth:generate-keys /var/www/drupal-example.org/keys
   *   Creates the keys in the /var/www/drupal-example.org/keys directory.
   *
   * @command simple-oauth:generate-keys
   * @aliases so:generate-keys, sogk
   *
   * @validate-module-enabled simple_oauth
   */
  public function generateKeys(string $keypath) {
    try {
      $this->keygen->generateKeys($keypath);
      $this->logger()->notice(
        'Keys successfully generated at {path}.',
        ['path' => $keypath]
      );
    }
    catch (FilesystemValidationException | ExtensionNotLoadedException $e) {
      $this->logger()->error($e->getMessage());
    }
  }

}
