<?php

namespace Drupal\simple_oauth;

use Drupal\Core\Entity\EntityInterface;
use Drupal\user\UserInterface;

/**
 * Interface for the EntityUpdateHookHandler.
 */
interface EntityUpdateHookHandlerInterface {

  /**
   * Handle invalidation of tokens secondary to entity update.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   Updated entity.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function handleEntityUpdate(EntityInterface $entity): void;

  /**
   * Handle invalidation of tokens secondary to user delete.
   *
   * @param \Drupal\user\UserInterface $user
   *   Updated user.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function handleUserDelete(UserInterface $user): void;

}
