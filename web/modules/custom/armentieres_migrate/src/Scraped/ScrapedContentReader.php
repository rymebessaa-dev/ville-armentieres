<?php

declare(strict_types=1);

namespace Drupal\armentieres_migrate\Scraped;

/**
 * Lit les pages scrapées (un fichier JSON par page) d'un dossier.
 */
final class ScrapedContentReader {

  /**
   * Suffixe ajouté aux balises <title> par le site actuel.
   */
  private const TITLE_SUFFIX = " | Ville d'Armentières";

  /**
   * Construit le lecteur.
   *
   * @param string $directory
   *   Dossier contenant les fichiers JSON.
   */
  public function __construct(private readonly string $directory) {}

  /**
   * Retourne les pages, triées par slug.
   *
   * @return list<array<string, mixed>>
   *   Les données de chaque page, avec un titre nettoyé.
   */
  public function pages(): array {
    if (!is_dir($this->directory)) {
      throw new \RuntimeException(sprintf('Dossier de contenu scrapé introuvable : %s', $this->directory));
    }
    $files = glob(rtrim($this->directory, '/') . '/*.json') ?: [];
    sort($files);
    $pages = [];
    foreach ($files as $file) {
      // Fichiers techniques du scraper (_progress.json…).
      if (str_starts_with(basename($file), '_')) {
        continue;
      }
      $data = json_decode((string) file_get_contents($file), TRUE);
      if (!is_array($data) || empty($data['slug'])) {
        continue;
      }
      $data['clean_title'] = $this->title($data);
      $pages[] = $data;
    }
    return $pages;
  }

  /**
   * Titre de la page : le h1, sinon la balise title sans le nom du site.
   *
   * @param array<string, mixed> $data
   *   Les données de la page.
   */
  private function title(array $data): string {
    $title = trim((string) ($data['h1'] ?? ''));
    if ($title === '') {
      $title = str_replace(self::TITLE_SUFFIX, '', (string) ($data['title'] ?? ''));
    }
    return trim((string) preg_replace('/\s+/u', ' ', $title));
  }

  /**
   * Indique si une page doit être écartée de l'import, et pourquoi.
   *
   * @param array<string, mixed> $data
   *   Les données de la page.
   *
   * @return string|null
   *   Le motif d'exclusion, ou NULL si la page est importée.
   */
  public static function exclusionReason(array $data): ?string {
    $html = (string) ($data['body_html'] ?? '');
    // Le site actuel renvoie vers une page de connexion pour un contenu non
    // public : pages de l'intranet des agents (redirection vers
    // intranet.ville-armentieres.fr) ou contenus dépubliés.
    if (str_contains($html, 'js-form-item-pass')) {
      return 'Contenu non public (intranet ou contenu réservé) : hors site public.';
    }
    if (empty($data['breadcrumb'])) {
      return "Page d'accueil : reconstruite avec le design (E10).";
    }
    if (str_contains($html, '<form')) {
      return 'Formulaire : repris avec les démarches (E04).';
    }
    return NULL;
  }

}
