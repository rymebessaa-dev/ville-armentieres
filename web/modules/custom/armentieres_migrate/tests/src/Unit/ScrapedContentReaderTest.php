<?php

declare(strict_types=1);

namespace Drupal\Tests\armentieres_migrate\Unit;

use Drupal\armentieres_migrate\Scraped\ScrapedContentReader;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Teste la lecture et le filtrage des pages scrapées.
 */
#[CoversClass(ScrapedContentReader::class)]
#[Group('armentieres_migrate')]
final class ScrapedContentReaderTest extends UnitTestCase {

  /**
   * Motifs d'exclusion selon le contenu de la page.
   *
   * @param array<string, mixed> $data
   *   Les données de la page.
   * @param string|null $expected
   *   Début du motif attendu, ou NULL si la page est importée.
   */
  #[DataProvider('providerExclusion')]
  public function testExclusionReason(array $data, ?string $expected): void {
    $reason = ScrapedContentReader::exclusionReason($data);
    if ($expected === NULL) {
      $this->assertNull($reason);
    }
    else {
      $this->assertIsString($reason);
      $this->assertStringStartsWith($expected, $reason);
    }
  }

  /**
   * Cas d'exclusion.
   *
   * @return array<string, array{0: array<string, mixed>, 1: string|null}>
   *   Les données de page et le motif attendu.
   */
  public static function providerExclusion(): array {
    $crumbs = [['text' => 'Accueil', 'href' => '/'], ['text' => 'Page']];
    return [
      'page importée' => [['breadcrumb' => $crumbs, 'body_html' => '<p>Texte</p>'], NULL],
      'page de connexion' => [
        ['breadcrumb' => [], 'body_html' => '<form><div class="js-form-item-pass"></div></form>'],
        'Contenu non public',
      ],
      "page d'accueil" => [['breadcrumb' => [], 'body_html' => '<p>Accueil</p>'], "Page d'accueil"],
      'formulaire' => [['breadcrumb' => $crumbs, 'body_html' => '<p>Intro</p><form></form>'], 'Formulaire'],
    ];
  }

  /**
   * Le lecteur ignore les fichiers techniques et nettoie les titres.
   */
  public function testPages(): void {
    $directory = sys_get_temp_dir() . '/armentieres_reader_' . getmypid();
    mkdir($directory);
    file_put_contents("$directory/_progress.json", '[]');
    file_put_contents("$directory/b-page.json", json_encode([
      'slug' => 'b-page',
      'h1' => '',
      'title' => "Titre B | Ville d'Armentières",
    ]));
    file_put_contents("$directory/a-page.json", json_encode(['slug' => 'a-page', 'h1' => '  Titre   A ']));
    try {
      $pages = (new ScrapedContentReader($directory))->pages();
      $this->assertSame(['a-page', 'b-page'], array_column($pages, 'slug'));
      $this->assertSame(['Titre A', 'Titre B'], array_column($pages, 'clean_title'));
    }
    finally {
      array_map('unlink', glob("$directory/*.json") ?: []);
      rmdir($directory);
    }
  }

}
