# Modèle de contenu

Référence du modèle construit dans Drupal. Chaque épic complète ce document pour son domaine.
Règles communes : [architecture](initiative-refonte-drupal11/arch-spine-refonte-site/arch-spine-refonte-site.md)
(AD-4 composants Paragraphs, AD-5 contenu sans mise en page, AD-7 fichiers en médias).

## Page (`page`) — E02

Page éditoriale : rubriques, pages d'information, pages de service.

| Champ | Nom machine | Type | Obligatoire | Usage |
|---|---|---|---|---|
| Titre | `title` | Texte | oui | Titre H1 de la page |
| Chapô | `field_lead` | Texte long, sans mise en forme | non | Introduction en une ou deux phrases |
| Composants | `field_components` | Paragraphes (multiple) | non | Corps de la page, dans l'ordre d'affichage |
| Alias d'URL | `path` | Chemin | — | Repris du site actuel pour les contenus migrés ([ADR 0002](adr/0002-strategie-url-a-plat.md)) |

Réglages : révisions activées, auteur et date non affichés, rattachable au menu principal.

## Composants (paragraphes)

| Composant | Nom machine | Champs | Usage |
|---|---|---|---|
| Texte | `text` | `field_text` (texte riche, format `basic_html`) | Titres H2–H6, paragraphes, listes, liens, gras, italique |
| Contact | `contact` | `field_title` (texte), `field_text` (texte riche) | Coordonnées d'un service : adresse, horaires, téléphone, e-mail |
| Liste de liens | `links` | `field_title` (texte, facultatif), `field_links` (liens, multiple) | « À lire également », cartes vers d'autres pages |

Les composants sont volontairement génériques en attendant le Figma : leur rendu sera défini par
les composants SDC du design system (E10). Les champs sont partagés entre composants
(`field_title`, `field_text`) pour faciliter les évolutions.

**À venir** : composants Image, Document, Vidéo (avec les médias), Accordéon et Chiffres clés
si le design les prévoit.
