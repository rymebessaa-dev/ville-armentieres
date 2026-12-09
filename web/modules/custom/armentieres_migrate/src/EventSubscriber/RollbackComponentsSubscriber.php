<?php

declare(strict_types=1);

namespace Drupal\armentieres_migrate\EventSubscriber;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\entity_reference_revisions\EntityReferenceRevisionsFieldItemList;
use Drupal\migrate\Event\MigrateEvents;
use Drupal\migrate\Event\MigrateRowDeleteEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Supprime les composants d'un contenu quand sa migration est annulée.
 *
 * Entity Reference Revisions ne supprime pas immédiatement les paragraphes
 * d'un contenu supprimé : sans ce nettoyage, un rollback laisserait des
 * paragraphes orphelins et la migration ne serait pas rejouable proprement
 * (INV-4).
 */
final class RollbackComponentsSubscriber implements EventSubscriberInterface {

  /**
   * Champs de composants à nettoyer sur les contenus.
   */
  private const COMPONENT_FIELDS = ['field_components'];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [MigrateEvents::PRE_ROW_DELETE => 'onPreRowDelete'];
  }

  /**
   * Supprime les paragraphes du contenu avant sa suppression.
   */
  public function onPreRowDelete(MigrateRowDeleteEvent $event): void {
    $migration = $event->getMigration();
    if (!in_array('armentieres', $migration->getMigrationTags(), TRUE)) {
      return;
    }
    if ($migration->getDestinationConfiguration()['plugin'] !== 'entity:node') {
      return;
    }
    $nid = $event->getDestinationIdValues()['nid'] ?? NULL;
    if ($nid === NULL) {
      return;
    }
    $node = $this->entityTypeManager->getStorage('node')->load($nid);
    if ($node === NULL) {
      return;
    }
    foreach (self::COMPONENT_FIELDS as $field) {
      if (!$node->hasField($field)) {
        continue;
      }
      $items = $node->get($field);
      if ($items instanceof EntityReferenceRevisionsFieldItemList) {
        foreach ($items->referencedEntities() as $paragraph) {
          $paragraph->delete();
        }
      }
    }
  }

}
