<?php

declare(strict_types=1);

namespace Drupal\armentieres_migrate\Plugin\migrate\source;

use Drupal\armentieres_migrate\Scraped\ScrapedContentReader;
use Drupal\armentieres_migrate\Scraped\ScrapedPageParser;
use Drupal\migrate\Attribute\MigrateSource;
use Drupal\migrate\Plugin\MigrateIdMapInterface;
use Drupal\migrate\Plugin\MigrationInterface;
use Drupal\migrate\Plugin\migrate\source\SourcePluginBase;
use Drupal\migrate\Row;

/**
 * Pages du site actuel, scrapées en JSON (un fichier par page).
 *
 * Configuration :
 * - path : dossier des fichiers JSON, relatif à la racine web (DRUPAL_ROOT)
 *   ou absolu.
 *
 * @code
 * source:
 *   plugin: armentieres_scraped_page
 *   path: '../content/scraped'
 * @endcode
 */
#[MigrateSource('armentieres_scraped_page')]
final class ScrapedPage extends SourcePluginBase {

  /**
   * {@inheritdoc}
   */
  protected function initializeIterator(): \Iterator {
    $parser = new ScrapedPageParser();
    $rows = [];
    foreach ($this->reader()->pages() as $data) {
      $parsed = $parser->parse((string) ($data['body_html'] ?? ''));
      $rows[] = [
        'slug' => $data['slug'],
        'url' => $data['url'] ?? '',
        'title' => $data['clean_title'],
        'alias' => '/' . $data['slug'],
        'lead' => $parsed['lead'],
        'components' => $parsed['components'],
        'dropped' => $parsed['dropped'],
        'exclusion' => ScrapedContentReader::exclusionReason($data),
        'scraped_at' => $data['scraped_at'] ?? '',
      ];
    }
    return new \ArrayIterator($rows);
  }

  /**
   * {@inheritdoc}
   */
  public function prepareRow(Row $row): bool {
    $exclusion = $row->getSourceProperty('exclusion');
    if (is_string($exclusion) && $exclusion !== '') {
      // Même traitement que SourcePluginBase::prepareRow() pour une ligne
      // ignorée : message consultable via migrate:messages, statut « ignoré ».
      $this->idMap->saveMessage($row->getSourceIdValues(), $exclusion, MigrationInterface::MESSAGE_INFORMATIONAL);
      $this->idMap->saveIdMapping($row, [], MigrateIdMapInterface::STATUS_IGNORED);
      $this->currentRow = NULL;
      $this->currentSourceIds = NULL;
      return FALSE;
    }
    return parent::prepareRow($row);
  }

  /**
   * {@inheritdoc}
   */
  public function fields(): array {
    return [
      'slug' => $this->t('Slug (alias sans la barre oblique)'),
      'url' => $this->t('URL sur le site actuel'),
      'title' => $this->t('Titre'),
      'alias' => $this->t('Alias de la page'),
      'lead' => $this->t('Chapô'),
      'components' => $this->t('Composants analysés'),
      'dropped' => $this->t('Éléments écartés, par motif'),
      'exclusion' => $this->t("Motif d'exclusion de l'import"),
      'scraped_at' => $this->t('Date du scraping'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getIds(): array {
    return ['slug' => ['type' => 'string', 'max_length' => 255]];
  }

  /**
   * {@inheritdoc}
   */
  public function __toString(): string {
    return 'Pages scrapées : ' . $this->directory();
  }

  /**
   * Lecteur du dossier configuré.
   */
  private function reader(): ScrapedContentReader {
    return new ScrapedContentReader($this->directory());
  }

  /**
   * Chemin absolu du dossier configuré.
   */
  private function directory(): string {
    $path = (string) ($this->configuration['path'] ?? '../content/scraped');
    return str_starts_with($path, '/') ? $path : DRUPAL_ROOT . '/' . $path;
  }

}
