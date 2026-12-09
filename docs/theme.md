# Thème Armentières

Thème du site (`web/themes/custom/armentieres`), intégré d'après la **maquette d'accueil
d'Ophélie Maramotti** (branche `Webdesign`). Il reprend ses couleurs, polices, en-tête,
menu, onglet Accessibilité et pied de page, et met en forme les composants de contenu.

## Modifier le design

| Je veux changer… | Fichier |
|---|---|
| Une couleur, un arrondi, une police | [`css/tokens.css`](../web/themes/custom/armentieres/css/tokens.css) |
| Les titres, liens, boutons communs | [`css/base.css`](../web/themes/custom/armentieres/css/base.css) |
| La largeur de lecture, les marges de page | [`css/layout.css`](../web/themes/custom/armentieres/css/layout.css) |
| Un composant précis | `components/<composant>/<composant>.css` (tableau ci-dessous) |

Chaque composant a son propre dossier : gabarit (`.twig`), styles (`.css`), comportement
(`.js` si besoin) et description (`.component.yml`). Drupal charge automatiquement le CSS
d'un composant quand il est affiché.

| Composant | Rôle | D'après la maquette |
|---|---|---|
| `utility-bar` | Téléphone, taille du texte | `.utilitaire` |
| `site-header` | Logo, emplacement du menu, bouton mobile | `header.site` |
| `main-menu` | Onglets déroulants, menu mobile | `nav.principal` |
| `accessibility-panel` | Taille du texte, contraste, police lisible, espacement, liens soulignés, animations | `#sm-access` |
| `site-footer` | Logo, réseaux, lieux d'accueil, liens légaux | `footer` |
| `page-header` | Titre et chapô d'une page | *(pas de maquette : déduit de `.section-head`)* |
| `text` | Texte riche des pages | *(pas de maquette)* |
| `contact-card` | Encart contact d'un service | *(pas de maquette)* |
| `link-list` | Liste « À lire également » | *(pas de maquette : déduit de `.evt-ligne`)* |

Les composants marqués *pas de maquette* attendent une **maquette de page intérieure**.

## Voir ses changements

```bash
ddev drush cr          # après une modification de .twig, .yml ou d'un nouveau fichier
```

Pour voir le CSS sans vider le cache à chaque fois, désactiver l'agrégation en local :
*Administration › Configuration › Développement › Performance*, décocher les deux cases.

## Polices

Lexend, Public Sans et Atkinson Hyperlegible sont **auto-hébergées** dans `fonts/`
(licence SIL OFL), au lieu d'être chargées depuis Google : pas de transfert de données
des visiteurs vers un tiers (RGPD).

## Réglages d'accessibilité

L'onglet Accessibilité pose une classe sur `<html>` (`contraste`, `lisible`, `espace`,
`souligne`, `calme`, et `grand` pour la taille du texte). Les choix sont mémorisés dans le
navigateur et appliqués avant l'affichage par `js/preferences-init.js`.

## Informations pratiques

Téléphone, lieux d'accueil du pied de page, réseaux sociaux et liens de l'onglet
Accessibilité sont pour l'instant définis dans `_armentieres_site_info()`
([`armentieres.theme`](../web/themes/custom/armentieres/armentieres.theme)). Ils seront
rendus modifiables depuis l'administration (épic Contribution).

## Différences assumées avec la maquette

- **Organisation du menu** : la maquette propose *Ma ville, Démarches, Événements,
  Famille…* ; le menu reste celui du site actuel (*Pratique, Citoyenne, Animée,
  Attractive*) tant que la réorganisation n'est pas décidée avec la Ville.
- **Bandeau de vigilance, horaires d'ouverture du jour, recherche** : pas encore de
  données ni de fonctionnalité derrière, non intégrés.
- **Page d'accueil** (en ce moment, actualités, agenda, commerçants…) : dépend des types
  de contenu à venir (E03, E05, E06).
