<?php

declare(strict_types=1);

namespace Drupal\armentieres_migrate\Plugin\migrate\source;

use Drupal\armentieres_migrate\Scraped\ScrapedContentReader;
use Drupal\migrate\Attribute\MigrateSource;
use Drupal\migrate\Plugin\migrate\source\SourcePluginBase;

/**
 * Arborescence du menu principal, reconstruite à partir des fils d'Ariane.
 *
 * Chaque élément d'un fil d'Ariane devient une entrée de menu, identifiée
 * par son chemin sur le site actuel (sans barre oblique). Les entrées sont
 * émises parents d'abord, pour que menu_link_parent les retrouve.
 *
 * Configuration :
 * - path : dossier des fichiers JSON (voir armentieres_scraped_page).
 * - roots : (facultatif) chemins des entrées de premier niveau à garder.
 *   Les pages dont le fil d'Ariane ne part pas d'une de ces entrées
 *   (mentions légales, portraits…) sont importées mais restent hors du menu.
 *
 * @code
 * source:
 *   plugin: armentieres_scraped_menu
 *   path: '../content/scraped'
 *   roots: [pratique, citoyenne, animee, attractive]
 * @endcode
 */
#[MigrateSource('armentieres_scraped_menu')]
final class ScrapedMenu extends SourcePluginBase {

  /**
   * {@inheritdoc}
   */
  protected function initializeIterator(): \Iterator {
    $items = [];
    $roots = array_map('strval', (array) ($this->configuration['roots'] ?? []));
    foreach ($this->reader()->pages() as $data) {
      if (ScrapedContentReader::exclusionReason($data) !== NULL) {
        continue;
      }
      // Le premier élément est « Accueil » : il n'entre pas dans le menu.
      $trail = array_slice($data['breadcrumb'], 1);
      if ($roots !== [] && !in_array($this->pathOf((string) ($trail[0]['href'] ?? '')), $roots, TRUE)) {
        continue;
      }
      $parent = '';
      foreach ($trail as $depth => $crumb) {
        $is_last = $depth === array_key_last($trail);
        $id = $is_last ? $data['slug'] : $this->pathOf((string) ($crumb['href'] ?? ''));
        if ($id === '') {
          // Élément sans lien : identifié par son parent et son libellé.
          $id = $parent . '>' . trim((string) $crumb['text']);
        }
        $title = $is_last ? $data['clean_title'] : trim((string) $crumb['text']);
        if (!isset($items[$id])) {
          // Premier niveau : ordre de la configuration « roots ».
          $root_position = $depth === 0 ? array_search($id, $roots, TRUE) : FALSE;
          $items[$id] = [
            'id' => $id,
            'title' => $title,
            'parent' => $parent,
            'depth' => $depth,
            'weight' => $root_position !== FALSE
              ? $root_position
              : count(array_filter($items, static fn(array $item): bool => $item['parent'] === $parent)),
          ];
        }
        elseif ($is_last) {
          // La page elle-même fait foi pour son libellé.
          $items[$id]['title'] = $title;
        }
        $parent = $id;
      }
    }
    // Une page peut figurer dans plusieurs fils d'Ariane à des profondeurs
    // différentes : la profondeur utile est celle de l'arbre final.
    foreach ($items as $id => $item) {
      $items[$id]['depth'] = $this->depthOf($id, $items);
    }
    // Parents avant enfants, puis ordre d'apparition.
    uasort($items, static fn(array $a, array $b): int => [
      $a['depth'],
      $a['parent'],
      $a['weight'],
    ] <=> [
      $b['depth'],
      $b['parent'],
      $b['weight'],
    ]);
    return new \ArrayIterator(array_values($items));
  }

  /**
   * Profondeur d'une entrée dans l'arbre final, en suivant ses parents.
   *
   * @param string $id
   *   Identifiant de l'entrée.
   * @param array<string, array<string, mixed>> $items
   *   Toutes les entrées, indexées par identifiant.
   */
  private function depthOf(string $id, array $items): int {
    $depth = 0;
    $seen = [$id => TRUE];
    $parent = (string) $items[$id]['parent'];
    while ($parent !== '' && isset($items[$parent]) && !isset($seen[$parent])) {
      $seen[$parent] = TRUE;
      $depth++;
      $parent = (string) $items[$parent]['parent'];
    }
    return $depth;
  }

  /**
   * Chemin d'une URL du site actuel, sans barre oblique initiale.
   */
  private function pathOf(string $href): string {
    $path = (string) parse_url($href, PHP_URL_PATH);
    return trim($path, '/');
  }

  /**
   * {@inheritdoc}
   */
  public function fields(): array {
    return [
      'id' => $this->t('Chemin sur le site actuel (identifiant)'),
      'title' => $this->t('Libellé'),
      'parent' => $this->t('Identifiant du parent'),
      'depth' => $this->t('Profondeur'),
      'weight' => $this->t('Poids parmi les éléments frères'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getIds(): array {
    return ['id' => ['type' => 'string', 'max_length' => 255]];
  }

  /**
   * {@inheritdoc}
   */
  public function __toString(): string {
    return 'Menu reconstruit depuis les fils d\'Ariane : ' . $this->directory();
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
