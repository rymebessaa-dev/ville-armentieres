<?php

declare(strict_types=1);

namespace Drupal\Tests\armentieres_migrate\Unit;

use Drupal\armentieres_migrate\Scraped\ScrapedPageParser;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Teste le découpage du HTML scrapé en composants.
 */
#[CoversClass(ScrapedPageParser::class)]
#[Group('armentieres_migrate')]
final class ScrapedPageParserTest extends UnitTestCase {

  /**
   * Le parseur testé.
   */
  private ScrapedPageParser $parser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->parser = new ScrapedPageParser();
  }

  /**
   * Le chapô est extrait en texte brut, le sommaire JavaScript est ignoré.
   */
  public function testLeadAndSummary(): void {
    $result = $this->parser->parse(
      '<article><div class="lead col-12"><p>Une   <span>introduction</span>.</p></div>'
      . '<div class="page-summary col-lg-3" data-selector-page-summary=""></div>'
      . '<div class="a-edito col-12"><p>Corps.</p></div></article>'
    );
    $this->assertSame('Une introduction.', $result['lead']);
    $this->assertCount(1, $result['components']);
    $this->assertSame(['type' => 'text', 'text' => '<p>Corps.</p>'], $result['components'][0]);
  }

  /**
   * Le balisage du thème est retiré, la structure éditoriale conservée.
   */
  public function testMarkupIsCleaned(): void {
    $result = $this->parser->parse(
      '<div class="a-edito col-12 field-content"><div class="a-edito">'
      . '<h2><span><span style="color:red">Titre</span></span></h2>'
      . '<p class="x"><b>Gras</b> et <i>italique</i> <i aria-hidden="true" data-icon="arrow"></i></p>'
      . '<p>&nbsp;</p><ul><li>Un</li><li></li></ul>'
      . '<p><a href="https://www.ville-armentieres.fr/une-page?x=1" class="btn">Lien</a></p>'
      . '</div></div>'
    );
    $text = $result['components'][0]['text'];
    $this->assertStringNotContainsString('class=', $text);
    $this->assertStringNotContainsString('style=', $text);
    $this->assertStringNotContainsString('<span', $text);
    $this->assertStringContainsString('<h2>Titre</h2>', $text);
    $this->assertStringContainsString('<strong>Gras</strong> et <em>italique</em>', $text);
    $this->assertStringContainsString('<li>Un</li>', $text);
    $this->assertStringNotContainsString('<li></li>', $text);
    $this->assertStringNotContainsString('&nbsp;', $text);
    $this->assertStringContainsString('<a href="/une-page?x=1">Lien</a>', $text);
  }

  /**
   * Un encart contact imbriqué dans le texte devient un composant séparé.
   */
  public function testNestedContactIsSplit(): void {
    $result = $this->parser->parse(
      '<div class="a-edito col-12"><p>Avant.</p>'
      . '<div class="highlight module shadow"><h2 class="highlight__head"><span class="highlight__head__text">Contact</span></h2>'
      . '<div class="highlight__content"><h3>Service Vie scolaire</h3><p>57, rue Paul Bert</p>'
      . '<p><span class="spamspan"><span class="u">ecoles</span><img alt="at" class="spamspan-image" src="/x.gif"/>'
      . '<span class="d">ville-armentieres<span class="o"> [point] </span>fr</span>'
      . '<span class="t"> (Contacter le service par e-mail)</span></span></p></div></div>'
      . '<p>Après.</p></div>'
    );
    $types = array_column($result['components'], 'type');
    $this->assertSame(['text', 'contact', 'text'], $types);
    $contact = $result['components'][1];
    $this->assertSame('Service Vie scolaire', $contact['title']);
    $this->assertStringContainsString('<a href="mailto:ecoles@ville-armentieres.fr">ecoles@ville-armentieres.fr</a>', $contact['text']);
    $this->assertStringNotContainsString('Contacter le service', $contact['text']);
    $this->assertStringNotContainsString('Service Vie scolaire', $contact['text']);
  }

  /**
   * Un bloc « À lire également » devient une liste de liens.
   */
  public function testGalleryLinks(): void {
    $result = $this->parser->parse(
      '<div class="gallery-links module"><h2 class="text-icon"><i aria-hidden="true"></i><span>À lire également</span></h2>'
      . '<ul><li><a href="/node/795"><span>Des ruches</span></a></li>'
      . '<li><a href="https://www.ville-armentieres.fr/le-cimetiere-de-demain">Le cimetière</a></li>'
      . '<li><a href="https://www.service-public.fr/">Service public</a></li>'
      . '<li><a href="tel:0361762121">Appeler</a></li></ul></div>'
    );
    $this->assertSame([
      'type' => 'links',
      'title' => 'À lire également',
      'links' => [
        ['uri' => 'internal:/node/795', 'title' => 'Des ruches'],
        ['uri' => 'internal:/le-cimetiere-de-demain', 'title' => 'Le cimetière'],
        ['uri' => 'https://www.service-public.fr/', 'title' => 'Service public'],
      ],
    ], $result['components'][0]);
  }

  /**
   * Les cartes de carrousel avec lien forment une liste ; sans lien, du texte.
   */
  public function testCarouselCards(): void {
    $result = $this->parser->parse(
      '<ul class="slides">'
      . '<li class="slide-item card"><h3 class="slide-title">Fiche A</h3><a class="stretched-link" href="/fiche-a">Lire</a></li>'
      . '<li class="slide-item card"><h3 class="slide-title">Fiche B</h3><a class="stretched-link" href="/fiche-b">Lire</a></li>'
      . '</ul>'
      . '<div class="widget-personnes"><h2>Le Maire</h2><ul class="slides">'
      . '<li class="slide-item card"><div class="card-body" style="background-image: url(x.jpg)"></div>'
      . '<div class="slide-subtitle"><span class="slide-cat">Direction</span></div>'
      . '<h3 class="slide-title"> Jean DUPONT </h3><div class="slide-lead"><p><strong>Maire</strong></p></div>'
      . '<button class="showMore">Lire la suite</button></li></ul>'
      . '<p class="btn btn-primary" data-end-slider="">Fin du carousel</p></div>'
    );
    $this->assertSame('links', $result['components'][0]['type']);
    $this->assertSame([
      ['uri' => 'internal:/fiche-a', 'title' => 'Fiche A'],
      ['uri' => 'internal:/fiche-b', 'title' => 'Fiche B'],
    ], $result['components'][0]['links']);
    $this->assertSame('text', $result['components'][1]['type']);
    $this->assertStringContainsString('<h3>Jean DUPONT</h3>', $result['components'][1]['text']);
    $this->assertStringContainsString('<p>Direction</p>', $result['components'][1]['text']);
    $this->assertStringContainsString('<strong>Maire</strong>', $result['components'][1]['text']);
    $this->assertStringNotContainsString('Fin du carousel', $result['components'][1]['text']);
    $this->assertSame(1, $result['dropped']['image']);
  }

  /**
   * Un document intégré est conservé sous forme de lien de téléchargement.
   */
  public function testEmbeddedDocumentBecomesLink(): void {
    $result = $this->parser->parse(
      '<div class="a-edito"><h2>Ordre du jour</h2><div class="embedded-entity" data-entity-type="media">'
      . '<div class="rte-item document module"><img src="/thumb.jpg" alt=""/>'
      . '<h3 class="document__title">Ordre du jour du 19 mai</h3>'
      . '<div class="document__description"><p>Document à remettre à l’enseignant.</p></div>'
      . '<a class="document__link btn" download="" href="/download/file/2944?key=abc">Télécharger</a>'
      . '<p class="document__infos"><span class="document__infos__size">Taille : 304.17 Ko</span>'
      . '<span class="document__infos__type">Extension du fichier : pdf</span>'
      . '<span class="document__infos__type">Publié le 22 Juil. 2022</span></p></div></div></div>'
    );
    $text = $result['components'][0]['text'];
    $this->assertStringContainsString('<a href="/download/file/2944?key=abc">Ordre du jour du 19 mai (pdf, 304.17 Ko)</a>', $text);
    $this->assertStringContainsString('<p>Document à remettre à l’enseignant.</p>', $text);
    $this->assertStringNotContainsString('Publié le', $text);
    $this->assertSame(['document' => 1], $result['dropped']);
  }

  /**
   * Image intégrée : légende conservée ; album photo : titre et taille.
   */
  public function testImageCaptionAndGallery(): void {
    $result = $this->parser->parse(
      '<div class="a-edito"><div class="embedded-entity" data-entity-type="media"><div class="rte-item image">'
      . '<figure aria-label="Inauguration, Archives municipales, 3 Fi 11077" class="figure"><img src="a.jpg" alt=""/></figure>'
      . '</div></div>'
      . '<div class="embedded-entity"><div class="display-standard image-gallery"><h3>Conseil du 29 septembre</h3>'
      . '<div class="image-gallery__section"><p>Cet album contient 58 éléments.</p>'
      . '<div class="image-gallery__section__photos"><img src="b.jpg"/></div></div>'
      . '<button class="btn" data-link-gallery="">Découvrir l\'album</button></div></div></div>'
    );
    $text = $result['components'][0]['text'];
    $this->assertStringContainsString('<p><em>Inauguration, Archives municipales, 3 Fi 11077</em></p>', $text);
    $this->assertStringContainsString('<p>Album photo : Conseil du 29 septembre (58 éléments)</p>', $text);
    $this->assertSame(['image' => 1, 'gallery' => 1], $result['dropped']);
  }

  /**
   * Iframes : YouTube en lien « watch », autre service en lien titré.
   */
  public function testIframesBecomeLinks(): void {
    $result = $this->parser->parse(
      '<div class="a-edito"><p>Intro</p>'
      . '<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ?rel=0" width="560"></iframe>'
      . '<div class="a-iframe rte-item"><iframe src="https://saasweb.arpege.fr/armentieres/Resultats?idtos=185" '
      . 'title="Résultats électoraux"></iframe></div>'
      . '<a class="back-to-list" href="/actualites"><span class="sr-only">Retour</span> Retour à la liste</a></div>'
    );
    $text = $result['components'][0]['text'];
    $this->assertStringContainsString('<a href="https://www.youtube.com/watch?v=dQw4w9WgXcQ">Voir la vidéo</a>', $text);
    $this->assertStringContainsString('<a href="https://saasweb.arpege.fr/armentieres/Resultats?idtos=185">Résultats électoraux</a>', $text);
    $this->assertStringNotContainsString('Retour à la liste', $text);
    $this->assertSame(['video' => 1, 'embed' => 1], $result['dropped']);
  }

  /**
   * Rubrique : les vignettes deviennent une liste de liens titrés.
   */
  public function testRubriqueTeasersBecomeLinks(): void {
    $result = $this->parser->parse(
      '<div class="field__item lead hat"><p>Vous êtes dans la bonne rubrique !</p></div>'
      . '<div class="rubrique row">'
      . '<div class="rubrique__result col-lg-3"><div class="teaser"><img src="a.jpg" alt=""/>'
      . '<h2><span>Le Cimetière</span></h2><p>Résumé.</p>'
      . '<div class="teaser__more"><a class="teaser__link stretched-link" href="/le-cimetiere">Lire la suite</a></div></div></div>'
      . '<div class="rubrique__result col-lg-3"><div class="teaser">'
      . '<h2><span>Recensement</span></h2>'
      . '<div class="teaser__more"><a class="teaser__link stretched-link" href="/recensement-de-la-population">Lire la suite</a></div></div></div>'
      . '</div>'
    );
    $this->assertSame('Vous êtes dans la bonne rubrique !', $result['lead']);
    $expected = [
      'type' => 'links',
      'title' => '',
      'links' => [
        ['uri' => 'internal:/le-cimetiere', 'title' => 'Le Cimetière'],
        ['uri' => 'internal:/recensement-de-la-population', 'title' => 'Recensement'],
      ],
    ];
    $this->assertSame([$expected], $result['components']);
  }

  /**
   * Fiche démarche : libellés en gras ; liste de démarches en liens.
   */
  public function testDemarche(): void {
    $fiche = $this->parser->parse(
      '<div class="demarche__box"><div class="demarche__box--category"><span>Catégories</span><ul><li>État-civil</li></ul></div>'
      . '<div class="demarche__box--process-location"><span class="demarche__box--process-location">Emplacement</span>'
      . '<p>Dans n’importe quelle mairie.</p></div></div>'
    );
    $this->assertSame(
      "<p><strong>Catégories</strong></p>\n<ul>\n<li>État-civil</li>\n</ul>\n<p><strong>Emplacement</strong></p>\n<p>Dans n’importe quelle mairie.</p>",
      $fiche['components'][0]['text'],
    );

    $liste = $this->parser->parse(
      '<div>Résultat(s) 1 à 20 sur 20 résultats</div><ul class="demarches"><h2>A</h2>'
      . '<li class="demarches__item"><div><a class="stretched-link" href="/acte-de-deces"><span>Acte de décès</span></a>'
      . '<div class="demarches__item__body"><span>Catégories :</span><ul><li>État-civil</li></ul></div></div></li>'
      . '</ul>'
    );
    $this->assertSame(['text', 'links'], array_column($liste['components'], 'type'));
    $this->assertSame('<h2>A</h2>', $liste['components'][0]['text']);
    $this->assertSame([['uri' => 'internal:/acte-de-deces', 'title' => 'Acte de décès']], $liste['components'][1]['links']);
  }

  /**
   * Un fichier audio intégré devient un lien d'écoute.
   */
  public function testEmbeddedAudioBecomesLink(): void {
    $result = $this->parser->parse(
      '<div class="a-edito"><div class="embedded-entity"><div class="rte-item audio module">'
      . '<div class="media-content-title"><i aria-hidden="true" data-icon="audio"></i><h3 id="audio_1">1st panel</h3></div>'
      . '<div class="media-content-audio"><audio class="audio-player" controls="">'
      . '<source src="https://www.ville-armentieres.fr/sites/default/files/panneau%201.mp3" type="audio/mpeg"/>'
      . '</audio></div></div></div></div>'
    );
    $this->assertSame(
      '<p><a href="/sites/default/files/panneau%201.mp3">Écouter : 1st panel</a></p>',
      $result['components'][0]['text'],
    );
    $this->assertSame(['audio' => 1], $result['dropped']);
  }

  /**
   * Les éléments d'interface et les images sont écartés et comptabilisés.
   */
  public function testDroppedElementsAreCounted(): void {
    $result = $this->parser->parse(
      '<div class="a-edito"><p>Texte <img src="a.jpg" alt=""/></p><button>Ok</button>'
      . '<form><input type="text"/></form><svg><path d="M0"/></svg></div>'
    );
    $this->assertSame('<p>Texte</p>', $result['components'][0]['text']);
    $this->assertSame(['image' => 1, 'ui' => 1, 'form' => 1, 'icon' => 1], $result['dropped']);
  }

}
