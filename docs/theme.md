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

## Page d'accueil

Gabarit `templates/layout/page--front.html.twig`, composé des sections de la maquette :

| Composant | Section |
|---|---|
| `home-hero` | Bandeau photo, titre, recherche, « En ce moment » (infos du jour, temps forts) |
| `featured-band` | « À la une » |
| `news-cards` | L'actualité |
| `agenda-home` | L'agenda (filtres, événement mis en avant, mini-calendrier) |
| `key-figures` | Grand projet en chiffres |
| `shops-highlight` | Commerçants à l'honneur |
| `photo-albums` | En images |
| `publications` | Publications |
| `newsletter` | Lettre d'information |

Le **contenu** (textes, dates, chiffres) est celui de la maquette, dans
[`data/accueil.yml`](../web/themes/custom/armentieres/data/accueil.yml). C'est un contenu de
démonstration : il sera remplacé par les vrais contenus (actualités et agenda E03,
annuaire E05, photothèque et kiosque E06) sans toucher aux composants. Chaque lien pointe
vers la page importée correspondante si elle existe ; sinon l'élément s'affiche sans lien.

**Photos** : celles de la maquette ne sont **pas copiées dans le thème** (droits à vérifier,
travail d'Ophélie). `ddev maquette-photos` (lancé aussi par `ddev setup`) les extrait de la
maquette de la branche `Webdesign` vers `web/sites/default/files/maquette/` (dossier ignoré
par git). Si Ophélie modifie ses photos, relancer la commande. Sans elles, les sections
affichent les aplats de couleur prévus par la maquette.

## Menu principal

Organisation de la maquette (*Ma ville, Démarches, Événements, Famille, Se déplacer*),
importée par la migration `site_menu_main` : chaque lien pointe vers la première page
existante parmi des adresses candidates, sinon l'entrée reste sans lien. Après un nouvel
import de contenu, relancer `ddev drush migrate:import site_menu_main --update` pour relier
les entrées qui ont trouvé leur page. La phrase d'introduction d'un onglet est la
*description* du lien ; le bouton « Toutes mes démarches en ligne » est le lien de l'onglet.

L'arborescence du site actuel (*Pratique, Citoyenne, Animée, Attractive*) est conservée
dans le menu « Rubriques du site actuel », pour le fil d'Ariane et le plan du site.

## Non branchés pour l'instant

- **Recherche** du bandeau : envoie vers `/recherche`, qui sera créée avec l'épic
  Trouvabilité (E08).
- **Lettre d'information** : bouton désactivé tant que l'outil d'envoi n'est pas choisi.
- **Filtres de l'agenda** : visuels, comme dans la maquette, en attendant le type Événement.
- **Infos du jour** (météo, coupures) et **horaires du jour** : texte fixe de la maquette,
  à relier à une source de données.
- **Bandeau de vigilance** : non intégré (aucune alerte réelle à afficher).
