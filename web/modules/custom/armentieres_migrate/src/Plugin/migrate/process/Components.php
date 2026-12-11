<?php

declare(strict_types=1);

namespace Drupal\armentieres_migrate\Plugin\migrate\process;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\RevisionableInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\entity_reference_revisions\EntityReferenceRevisionsFieldItemList;
use Drupal\migrate\Attribute\MigrateProcess;
use Drupal\migrate\MigrateException;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Crée les paragraphes d'un contenu à partir des composants analysés.
 *
 * Entrée : la liste produite par ScrapedPageParser (type text, contact ou
 * links). Sortie : les références (target_id, target_revision_id) pour un
 * champ Entity Reference Revisions.
 *
 * Lors d'une mise à jour (migrate:import --update), les paragraphes du
 * contenu existant sont supprimés avant d'être recréés : la migration reste
 * rejouable sans laisser de paragraphes orphelins (INV-4).
 *
 * @code
 * field_components:
 *   plugin: armentieres_components
 *   source: components
 *   destination_field: field_components
 * @endcode
 */
#[MigrateProcess('armentieres_components', handle_multiples: TRUE)]
final class Components extends ProcessPluginBase implements ContainerFactoryPluginInterface {

  /**
   * Format de texte des composants (contribution, INV-5).
   */
  private const TEXT_FORMAT = 'basic_html';

  /**
   * {@inheritdoc}
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   *
   * @return list<array{target_id: int|string|null, target_revision_id: int|string|null}>
   *   Les références vers les paragraphes créés.
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property): array {
    $this->deleteExisting($row);

    $storage = $this->entityTypeManager->getStorage('paragraph');
    $references = [];
    foreach (is_array($value) ? $value : [] as $component) {
      $values = $this->paragraphValues($component);
      if ($values === NULL) {
        continue;
      }
      $paragraph = $storage->create($values);
      if (!$paragraph instanceof RevisionableInterface) {
        throw new MigrateException('Le paragraphe créé n\'est pas révisionnable.');
      }
      $paragraph->save();
      $references[] = [
        'target_id' => $paragraph->id(),
        'target_revision_id' => $paragraph->getRevisionId(),
      ];
    }
    return $references;
  }

  /**
   * Valeurs d'un paragraphe selon le type de composant.
   *
   * @param mixed $component
   *   Le composant analysé.
   *
   * @return array<string, mixed>|null
   *   Les valeurs de création, ou NULL si le composant est inexploitable.
   */
  private function paragraphValues(mixed $component): ?array {
    if (!is_array($component)) {
      return NULL;
    }
    return match ($component['type'] ?? NULL) {
      'text' => [
        'type' => 'text',
        'field_text' => ['value' => $component['text'], 'format' => self::TEXT_FORMAT],
      ],
      'contact' => [
        'type' => 'contact',
        'field_title' => $component['title'] !== '' ? $component['title'] : 'Contact',
        'field_text' => ['value' => $component['text'], 'format' => self::TEXT_FORMAT],
      ],
      'links' => [
        'type' => 'links',
        'field_title' => $component['title'],
        'field_links' => $component['links'],
      ],
      default => NULL,
    };
  }

  /**
   * Supprime les paragraphes du contenu déjà migré pour cette ligne.
   */
  private function deleteExisting(Row $row): void {
    $id_map = $row->getIdMap();
    $nid = $id_map['destid1'] ?? NULL;
    $field = (string) ($this->configuration['destination_field'] ?? 'field_components');
    if ($nid === NULL || $nid === '') {
      return;
    }
    $node = $this->entityTypeManager->getStorage('node')->load($nid);
    if ($node === NULL || !$node->hasField($field)) {
      return;
    }
    $items = $node->get($field);
    if ($items instanceof EntityReferenceRevisionsFieldItemList) {
      foreach ($items->referencedEntities() as $paragraph) {
        $paragraph->delete();
      }
    }
  }

}
