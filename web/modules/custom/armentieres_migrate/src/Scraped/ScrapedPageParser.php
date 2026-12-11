<?php

declare(strict_types=1);

namespace Drupal\armentieres_migrate\Scraped;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;

/**
 * Découpe le HTML d'une page du site actuel en composants propres.
 *
 * Le HTML scrapé contient le balisage du thème actuel (classes Bootstrap,
 * spans imbriqués, icônes, carrousels). Ce parseur extrait le chapô et une
 * liste ordonnée de composants (texte, contact, liste de liens) dont le HTML
 * ne garde que la structure éditoriale (INV-5 : contenu sans mise en page).
 *
 * Classe sans dépendance Drupal : testable unitairement.
 */
final class ScrapedPageParser {

  /**
   * Hôtes considérés comme le site actuel (liens rendus relatifs).
   */
  private const SITE_HOSTS = ['www.ville-armentieres.fr', 'ville-armentieres.fr'];

  /**
   * Balises conservées dans le texte nettoyé.
   */
  private const ALLOWED_TAGS = [
    'p', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'a', 'strong', 'em',
    'br', 'blockquote', 'cite', 'sup', 'sub', 'dl', 'dt', 'dd',
  ];

  /**
   * Balises renommées vers leur équivalent autorisé.
   */
  private const RENAMED_TAGS = ['b' => 'strong', 'h1' => 'h2'];

  /**
   * Balises supprimées avec leur contenu, et le motif comptabilisé.
   */
  private const DROPPED_TAGS = [
    'img' => 'image',
    'picture' => 'image',
    'figure' => 'image',
    'svg' => 'icon',
    'video' => 'video',
    'form' => 'form',
    'button' => 'ui',
    'input' => 'ui',
    'select' => 'ui',
    'textarea' => 'ui',
    'label' => 'ui',
    'script' => 'ui',
    'style' => 'ui',
    'noscript' => 'ui',
    'source' => 'ui',
  ];

  /**
   * Blocs spéciaux reconnus dans le corps de page.
   */
  private const SPECIAL_SELECTOR = '.lead, .page-summary, .highlight, .gallery-links, .slide-item, .rubrique__result, .demarches__item, .embedded-entity, .document, .file';

  /**
   * Compteurs des éléments écartés pendant l'analyse courante.
   *
   * @var array<string, int>
   */
  private array $dropped = [];

  /**
   * Composants produits pendant l'analyse courante.
   *
   * @var list<array<string, mixed>>
   */
  private array $components = [];

  /**
   * Chapô de la page courante.
   */
  private string $lead = '';

  /**
   * HTML de texte en attente d'être émis en composant.
   */
  private string $buffer = '';

  /**
   * Index du composant « liste de liens » du carrousel en cours, ou NULL.
   */
  private ?int $carousel = NULL;

  /**
   * Analyse le HTML d'une page.
   *
   * @return array{lead: string, components: list<array<string, mixed>>, dropped: array<string, int>}
   *   Le chapô (texte brut), les composants et les éléments écartés.
   */
  public function parse(string $html): array {
    $this->dropped = [];
    $this->components = [];
    $this->lead = '';
    $this->buffer = '';
    $this->carousel = NULL;

    $document = HTMLDocument::createFromString(
      '<!DOCTYPE html><html><body>' . $html . '</body></html>',
      LIBXML_NOERROR,
      'UTF-8',
    );
    if ($document->body !== NULL) {
      $this->walk($document->body);
    }
    $this->flush();

    return [
      'lead' => $this->lead,
      'components' => $this->mergeTexts($this->components),
      'dropped' => $this->dropped,
    ];
  }

  /**
   * Parcourt les enfants d'un conteneur et découpe aux blocs spéciaux.
   *
   * Le texte courant s'accumule ; chaque bloc spécial (contact, liens…)
   * clôt le texte en cours et devient son propre composant. Un conteneur
   * qui renferme un bloc spécial est parcouru récursivement.
   */
  private function walk(Node $parent): void {
    foreach (iterator_to_array($parent->childNodes) as $child) {
      if (!$child instanceof Element) {
        $this->buffer .= $this->cleanNode($child);
        continue;
      }
      $classes = ' ' . ($child->getAttribute('class') ?? '') . ' ';

      if (str_contains($classes, ' lead ')) {
        if ($this->lead === '') {
          $this->lead = $this->plainText($child);
        }
      }
      elseif (str_contains($classes, ' page-summary ')) {
        // Sommaire généré en JavaScript par le thème actuel : rien à reprendre.
        continue;
      }
      elseif (str_contains($classes, ' highlight ')) {
        $this->emit($this->contact($child));
      }
      elseif (str_contains($classes, ' gallery-links ')) {
        $this->emit($this->galleryLinks($child));
      }
      elseif (str_contains($classes, ' slide-item ')
        || str_contains($classes, ' rubrique__result ')
        || str_contains($classes, ' demarches__item ')) {
        // Carte vers une autre page : carrousel, vignette de rubrique,
        // élément d'une liste de démarches.
        $this->addCarouselLink($child);
      }
      elseif (str_contains($classes, ' embedded-entity ')
        || str_contains($classes, ' document ')
        || str_contains($classes, ' file ')) {
        $this->buffer .= $this->embedded($child);
      }
      elseif ($child->querySelector(self::SPECIAL_SELECTOR) !== NULL) {
        $this->walk($child);
      }
      else {
        $this->buffer .= $this->cleanNode($child);
      }
    }
  }

  /**
   * Émet un composant après avoir clos le texte en cours.
   *
   * @param array<string, mixed> $component
   *   Le composant.
   */
  private function emit(array $component): void {
    $this->flush();
    $this->components[] = $component;
    $this->carousel = NULL;
  }

  /**
   * Média intégré : lien vers le document ou la vidéo, image écartée.
   *
   * Les fichiers seront repris en entités Média (INV-6) ; en attendant, le
   * lien de téléchargement est conservé pour ne perdre aucune information.
   */
  private function embedded(Element $element): string {
    $download = $element->querySelector('a.document__link[href], a[download][href]');
    if ($download !== NULL) {
      $this->drop('document');
      $title = $element->querySelector('.document__title');
      $label = $title !== NULL ? $this->plainText($title) : $this->plainText($download);
      $infos = [];
      foreach ($element->querySelectorAll('.document__infos span') as $info) {
        $value = trim((string) preg_replace('/^[^:]+:\s*/u', '', $this->plainText($info)));
        if ($value !== '' && !str_starts_with(strtolower($info->textContent ?? ''), 'publié')) {
          $infos[] = $value;
        }
      }
      $suffix = $infos !== [] ? ' (' . implode(', ', array_reverse($infos)) . ')' : '';
      $href = htmlspecialchars($this->normalizeHref($download->getAttribute('href') ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
      $link = '<p><a href="' . $href . '">' . htmlspecialchars($label . $suffix, ENT_NOQUOTES | ENT_HTML5, 'UTF-8') . '</a></p>';
      // Descriptif éventuel du document, sous le lien.
      $description = $element->querySelector('.document__description');
      return $link . ($description !== NULL ? $this->cleanChildren($description) : '');
    }

    $iframe = $element->querySelector('iframe[src]');
    if ($iframe !== NULL) {
      return $this->iframeLink($iframe);
    }
    $anchor = $element->querySelector('a[href*="youtu"], a[href*="vimeo"], a[href*="dailymotion"]');
    $video = $anchor?->getAttribute('href');
    if ($video !== NULL && $video !== '') {
      $this->drop('video');
      $href = htmlspecialchars($this->normalizeHref($video), ENT_QUOTES | ENT_HTML5, 'UTF-8');
      return '<p><a href="' . $href . '">Voir la vidéo</a></p>';
    }
    // Fichier audio (podcast, audioguide) : lien d'écoute vers le fichier.
    $audio = $element->querySelector('audio source[src], audio[src]');
    if ($audio !== NULL) {
      $this->drop('audio');
      $title = $element->querySelector('h3, .media-content-title');
      $label = 'Écouter' . ($title !== NULL ? ' : ' . $this->plainText($title) : '');
      $href = htmlspecialchars($this->normalizeHref((string) $audio->getAttribute('src')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
      return '<p><a href="' . $href . '">' . htmlspecialchars($label, ENT_NOQUOTES | ENT_HTML5, 'UTF-8') . '</a></p>';
    }
    // Album photo (ouvert en JavaScript) : titre et nombre d'éléments, à
    // rebrancher sur la photothèque.
    $gallery = $element->querySelector('.image-gallery');
    if ($gallery !== NULL) {
      $this->drop('gallery');
      $title = $gallery->querySelector('h2, h3');
      $count = $gallery->querySelector('.image-gallery__section > p');
      $label = $title !== NULL ? $this->plainText($title) : 'sans titre';
      if ($count !== NULL && preg_match('/(\d+)/', $this->plainText($count), $matches)) {
        $label .= ' (' . $matches[1] . ' éléments)';
      }
      return '<p>Album photo : ' . htmlspecialchars($label, ENT_NOQUOTES | ENT_HTML5, 'UTF-8') . '</p>';
    }
    // Vidéo chargée en JavaScript par le thème actuel : on garde son titre.
    if ($element->querySelector('.media-content-video, .video') !== NULL) {
      $this->drop('video');
      $title = $element->querySelector('h3, .media-content-title');
      return $title !== NULL
        ? '<p>Vidéo : ' . htmlspecialchars($this->plainText($title), ENT_NOQUOTES | ENT_HTML5, 'UTF-8') . '</p>'
        : '';
    }

    // Image : écartée (reprise en média), mais sa légende est du contenu
    // (crédit, cote d'archive…).
    $this->drop('image');
    return $this->caption($element);
  }

  /**
   * Lien vers le contenu d'une iframe.
   *
   * Une vidéo YouTube intégrée devient un lien « watch », le format attendu
   * par le média « vidéo distante » de Drupal lors de la reprise des médias.
   */
  private function iframeLink(Element $iframe): string {
    $src = trim((string) $iframe->getAttribute('src'));
    if ($src === '') {
      $this->drop('embed');
      return '';
    }
    if (preg_match('#youtube(?:-nocookie)?\.com/embed/([\w-]{6,})#', $src, $matches)) {
      $this->drop('video');
      return '<p><a href="https://www.youtube.com/watch?v=' . $matches[1] . '">Voir la vidéo</a></p>';
    }
    $this->drop('embed');
    $title = trim((string) $iframe->getAttribute('title'));
    $label = $title !== '' ? $title : 'Voir le contenu';
    $href = htmlspecialchars($this->normalizeHref($src), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return '<p><a href="' . $href . '">' . htmlspecialchars($label, ENT_NOQUOTES | ENT_HTML5, 'UTF-8') . '</a></p>';
  }

  /**
   * Légende d'une image intégrée, en paragraphe italique.
   */
  private function caption(Element $element): string {
    $caption = '';
    $figcaption = $element->querySelector('figcaption');
    if ($figcaption !== NULL) {
      $caption = $this->plainText($figcaption);
    }
    if ($caption === '') {
      $figure = $element->querySelector('figure[aria-label]');
      $caption = $figure !== NULL ? trim((string) $figure->getAttribute('aria-label')) : '';
    }
    return $caption !== ''
      ? '<p><em>' . htmlspecialchars($caption, ENT_NOQUOTES | ENT_HTML5, 'UTF-8') . '</em></p>'
      : '';
  }

  /**
   * Ajoute une carte de carrousel à la liste de liens en cours.
   *
   * Une carte sans lien (fiche d'une personne, par exemple) est reprise
   * comme texte : son titre en h3 et son descriptif.
   */
  private function addCarouselLink(Element $card): void {
    $link = $this->slideLink($card);
    if ($link === NULL) {
      $title = $card->querySelector('.slide-title');
      $subtitle = $card->querySelector('.slide-subtitle');
      $lead = $card->querySelector('.slide-lead');
      if ($title !== NULL) {
        $this->buffer .= '<h3>' . htmlspecialchars($this->plainText($title), ENT_NOQUOTES | ENT_HTML5, 'UTF-8') . '</h3>';
      }
      // Fonction ou service de la personne (« Secteur Jeunesse »…).
      if ($subtitle !== NULL && $this->plainText($subtitle) !== '') {
        $this->buffer .= '<p>' . htmlspecialchars($this->plainText($subtitle), ENT_NOQUOTES | ENT_HTML5, 'UTF-8') . '</p>';
      }
      if ($lead !== NULL) {
        $this->buffer .= $this->cleanChildren($lead);
      }
      if ($card->querySelector('.card-body[style*="background-image"], img') !== NULL) {
        $this->drop('image');
      }
      return;
    }
    $this->flush();
    if ($this->carousel === NULL) {
      $this->components[] = ['type' => 'links', 'title' => '', 'links' => []];
      $this->carousel = array_key_last($this->components);
    }
    $this->components[$this->carousel]['links'][] = $link;
  }

  /**
   * Transforme le texte en attente en composant texte.
   */
  private function flush(): void {
    $text = $this->tidy($this->buffer);
    $this->buffer = '';
    if (strip_tags($text) !== '' && trim(html_entity_decode(strip_tags($text)), " \u{00A0}\n") !== '') {
      $this->components[] = ['type' => 'text', 'text' => $text];
      $this->carousel = NULL;
    }
  }

  /**
   * Encart de contact : titre (premier h3) et coordonnées.
   *
   * @return array<string, mixed>
   *   Le composant contact.
   */
  private function contact(Element $block): array {
    $content = $block->querySelector('.highlight__content') ?? $block;
    $title = '';
    $heading = $content->querySelector('h3, h4');
    if ($heading !== NULL) {
      $title = $this->plainText($heading);
      $heading->remove();
    }
    if ($title === '') {
      $head = $block->querySelector('.highlight__head__text');
      $title = $head !== NULL ? $this->plainText($head) : '';
    }
    return ['type' => 'contact', 'title' => $title, 'text' => $this->cleanChildren($content)];
  }

  /**
   * Bloc « À lire également » : titre et liens.
   *
   * @return array<string, mixed>
   *   Le composant liste de liens.
   */
  private function galleryLinks(Element $block): array {
    $heading = $block->querySelector('h2, h3');
    $links = [];
    foreach ($block->querySelectorAll('a[href]') as $anchor) {
      $link = $this->link($anchor->getAttribute('href') ?? '', $this->plainText($anchor));
      if ($link !== NULL) {
        $links[] = $link;
      }
    }
    return [
      'type' => 'links',
      'title' => $heading !== NULL ? $this->plainText($heading) : '',
      'links' => $links,
    ];
  }

  /**
   * Carte de carrousel : le lien principal et son titre.
   *
   * @return array{uri: string, title: string}|null
   *   Le lien, ou NULL si la carte n'en a pas d'exploitable.
   */
  private function slideLink(Element $block): ?array {
    $anchor = $block->querySelector('a.stretched-link[href], a[href]');
    if ($anchor === NULL) {
      return NULL;
    }
    // Titre de la carte : son titre visible plutôt que « Lire la suite ».
    $title = $block->querySelector('.slide-title, h2, h3');
    $text = $title !== NULL ? $this->plainText($title) : $this->plainText($anchor);
    return $this->link($anchor->getAttribute('href') ?? '', $text);
  }

  /**
   * Convertit un href en lien utilisable par un champ Lien.
   *
   * @return array{uri: string, title: string}|null
   *   Le lien, ou NULL pour un schéma non géré (tel:, mailto:, ancre).
   */
  private function link(string $href, string $title): ?array {
    $href = $this->normalizeHref($href);
    if (str_starts_with($href, '/')) {
      return ['uri' => 'internal:' . $href, 'title' => $title];
    }
    if (preg_match('#^https?://#i', $href)) {
      return ['uri' => $href, 'title' => $title];
    }
    return NULL;
  }

  /**
   * Rend relatifs les liens absolus vers le site actuel.
   */
  private function normalizeHref(string $href): string {
    $href = trim($href);
    $parts = parse_url($href);
    if (isset($parts['host']) && in_array(strtolower($parts['host']), self::SITE_HOSTS, TRUE)) {
      $href = ($parts['path'] ?? '/')
        . (isset($parts['query']) ? '?' . $parts['query'] : '')
        . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
    }
    return $href;
  }

  /**
   * HTML nettoyé des enfants d'un élément.
   */
  private function cleanChildren(Node $node): string {
    $html = '';
    foreach ($node->childNodes as $child) {
      $html .= $this->cleanNode($child);
    }
    return $this->tidy($html);
  }

  /**
   * Nettoie un nœud : garde la structure éditoriale, retire la présentation.
   */
  private function cleanNode(Node $node): string {
    if ($node instanceof Text) {
      // Compteur de résultats des listes de l'ancien site (« Résultat(s) 1 à
      // 20 sur 20 résultats ») : propre à l'affichage, pas au contenu.
      if (preg_match('/^\s*Résultat\(s\) \d+ à \d+ sur \d+ résultats?\s*$/u', $node->data)) {
        return '';
      }
      return htmlspecialchars($node->data, ENT_NOQUOTES | ENT_HTML5, 'UTF-8');
    }
    if (!$node instanceof Element) {
      return '';
    }

    $tag = strtolower($node->localName);
    $classes = ' ' . ($node->getAttribute('class') ?? '') . ' ';

    // Contenu intégré (vidéo YouTube, service externe) : lien vers le contenu.
    if ($tag === 'iframe') {
      return $this->iframeLink($node);
    }
    if (isset(self::DROPPED_TAGS[$tag])) {
      $this->drop(self::DROPPED_TAGS[$tag]);
      return '';
    }
    // Icône décorative.
    if ($tag === 'i' && $node->getAttribute('aria-hidden') === 'true') {
      return '';
    }
    // Adresse e-mail masquée par le module Spamspan.
    if (str_contains($classes, ' spamspan ')) {
      return $this->spamspan($node);
    }
    // Textes et liens techniques du thème actuel (lecteurs d'écran,
    // carrousels, retour à la liste des actualités).
    if (str_contains($classes, ' sr-only ') || str_contains($classes, ' visually-hidden ')
      || str_contains($classes, ' back-to-list ')
      || $node->hasAttribute('data-end-slider') || $node->hasAttribute('data-skip-slider')) {
      return '';
    }

    // Libellé d'un champ de fiche démarche (« Catégories », « Profils »,
    // « Emplacement ») : intitulé en gras au-dessus de sa valeur.
    if ($tag === 'span' && $node->parentElement !== NULL
      && $node->parentElement->firstElementChild === $node
      && preg_match('/(^| )demarche__box--/', (string) $node->parentElement->getAttribute('class'))) {
      $label = rtrim($this->plainText($node), " :\u{00A0}");
      return '<p><strong>' . htmlspecialchars($label, ENT_NOQUOTES | ENT_HTML5, 'UTF-8') . '</strong></p>';
    }

    $children = '';
    foreach ($node->childNodes as $child) {
      $children .= $this->cleanNode($child);
    }

    $tag = self::RENAMED_TAGS[$tag] ?? ($tag === 'i' ? 'em' : $tag);
    if (!in_array($tag, self::ALLOWED_TAGS, TRUE)) {
      // Balise de mise en page (div, span, article…) : on garde le contenu.
      return $children;
    }
    if ($tag === 'br') {
      return '<br>';
    }
    if ($tag === 'a') {
      $href = $this->normalizeHref($node->getAttribute('href') ?? '');
      if ($href === '') {
        return $children;
      }
      return '<a href="' . htmlspecialchars($href, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '">' . $children . '</a>';
    }
    return "<$tag>$children</$tag>";
  }

  /**
   * Reconstruit une adresse e-mail Spamspan en lien mailto.
   */
  private function spamspan(Element $node): string {
    $user = $node->querySelector('.u');
    $domain = $node->querySelector('.d');
    if ($user === NULL || $domain === NULL) {
      return '';
    }
    $email = trim($user->textContent ?? '') . '@' . trim(str_replace(' [point] ', '.', $domain->textContent ?? ''));
    $email = preg_replace('/\s+/', '', $email) ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      return htmlspecialchars($email, ENT_NOQUOTES | ENT_HTML5, 'UTF-8');
    }
    $safe = htmlspecialchars($email, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return '<a href="mailto:' . $safe . '">' . $safe . '</a>';
  }

  /**
   * Supprime les éléments vides et normalise les espaces.
   */
  private function tidy(string $html): string {
    $html = preg_replace('/[ \t\r\n]+/u', ' ', $html) ?? $html;
    // Éléments vides (espaces insécables compris), en boucle si imbriqués.
    do {
      $before = $html;
      $html = preg_replace('#<(p|li|h[2-6]|strong|em|ul|ol|blockquote|sup|sub)>(\s|&nbsp;|\x{00A0}|<br>)*</\1>#u', '', $html) ?? $html;
    } while ($html !== $before);
    // Retours à la ligne entre blocs pour un HTML lisible.
    $html = preg_replace('#\s*(</?(?:p|h[2-6]|ul|ol|li|blockquote|dl|dt|dd)>)\s*#', '$1', $html) ?? $html;
    $html = preg_replace('#(</(?:p|h[2-6]|ul|ol|li|blockquote|dl|dt|dd)>)#', "$1\n", $html) ?? $html;
    $html = preg_replace('#(<(?:ul|ol|dl)>)#', "$1\n", $html) ?? $html;
    $html = preg_replace('#<br>\s*(</p>)#', '$1', $html) ?? $html;
    return trim($html);
  }

  /**
   * Texte brut normalisé d'un élément.
   */
  private function plainText(Element $element): string {
    return trim(preg_replace('/\s+/u', ' ', $element->textContent ?? '') ?? '');
  }

  /**
   * Fusionne les composants texte consécutifs.
   *
   * @param list<array<string, mixed>> $components
   *   Les composants dans l'ordre du document.
   *
   * @return list<array<string, mixed>>
   *   Les composants, sans textes consécutifs ni listes vides.
   */
  private function mergeTexts(array $components): array {
    $merged = [];
    foreach ($components as $component) {
      if ($component['type'] === 'links' && $component['links'] === []) {
        continue;
      }
      $last = array_key_last($merged);
      if ($component['type'] === 'text' && $last !== NULL && $merged[$last]['type'] === 'text') {
        $merged[$last]['text'] .= "\n" . $component['text'];
        continue;
      }
      $merged[] = $component;
    }
    return $merged;
  }

  /**
   * Comptabilise un élément écarté.
   */
  private function drop(string $reason): void {
    $this->dropped[$reason] = ($this->dropped[$reason] ?? 0) + 1;
  }

}
