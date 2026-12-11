# Import du contenu scrapé

En attendant l'export de la base Drupal 10, le contenu public du site actuel est récupéré par
scraping (`scripts/scrape_armentieres.py`, un fichier JSON par page dans `content/scraped/`).
Le module `armentieres_migrate` l'importe dans le modèle Drupal 11.

> Cet import sert à construire et valider le modèle avec du vrai contenu. La migration
> définitive (AD-2, AD-8) lira la base Drupal 10, qui contient aussi les types de contenu,
> les médias et les contenus non publics.

## Commandes

```bash
# État des migrations
ddev drush migrate:status --tag=scraped

# Importer (ou compléter après un nouveau lot scrapé)
ddev drush migrate:import --tag=scraped

# Réimporter en mettant à jour les pages déjà importées
ddev drush migrate:import --tag=scraped --update

# Pages écartées et pourquoi
ddev drush migrate:messages scraped_node_page

# Tout annuler (pages, composants et menu)
ddev drush migrate:rollback --tag=scraped
```

Les migrations sont rejouables : `--update` et `rollback` ne laissent ni doublon ni composant
orphelin (INV-4).

## Migrations

| Migration | Source | Destination |
|---|---|---|
| `scraped_node_page` | `content/scraped/*.json` | Contenus `page` : titre, chapô, composants, alias d'origine |
| `scraped_menu_rubriques` | Fils d'Ariane des mêmes fichiers | Menu « Rubriques du site actuel » (4 univers : Pratique, Citoyenne, Animée, Attractive), pour le fil d'Ariane et le plan du site |
| `site_menu_main` | Organisation de la maquette | Menu principal : Ma ville, Démarches, Événements, Famille, Se déplacer (liens vers les pages existantes) |
| `site_menu_footer` | Liste fixe | Menu « Pied de page » : liens légaux |

## Correspondance

| Site actuel (HTML) | Drupal 11 |
|---|---|
| `h1` (sinon `<title>` sans « \| Ville d'Armentières ») | Titre |
| `.lead` | Chapô (`field_lead`) |
| `.a-edito` et texte libre | Composant **Texte** (HTML nettoyé : ni classe, ni style, ni `span`) |
| `.highlight` (encart Contact) | Composant **Contact** (titre = premier `h3`) |
| `.gallery-links` (« À lire également ») | Composant **Liste de liens** |
| Carrousel de cartes avec lien | Composant **Liste de liens** |
| Carte sans lien (élus…) | Texte : nom en `h3` et descriptif |
| E-mail masqué (Spamspan) | Lien `mailto:` reconstruit |
| Document intégré (PDF) | Lien « titre (pdf, taille) » vers l'adresse actuelle du fichier |
| Vidéo intégrée | « Vidéo : titre » (l'adresse n'est pas dans le HTML) |
| Image, icône, bouton, formulaire | Écartés et comptés (repris avec les médias / démarches) |
| Fil d'Ariane | Entrée du menu principal ; rubrique pas encore scrapée = entrée provisoire sans lien |
| Slug | Alias identique (`/carte-didentite`), Pathauto désactivé pour ces contenus |

## Pages écartées

| Motif | Exemples | Reprise prévue |
|---|---|---|
| Contenu non public | Le site actuel affiche une page de connexion : pages de l'**intranet des agents** (redirection vers `intranet.ville-armentieres.fr`, ex. `comprendre-ma-fiche-de-paie`) ou contenus dépubliés | Hors site public : pas de reprise. Le scraper peut ignorer les URL qui redirigent vers l'intranet |
| Page d'accueil | `homepage`, `page-daccueil` | Reconstruite avec le design (E10) |
| Formulaire | `nous-contacter`, `deposer-votre-candidature`, `formulaire-de-demande-dacte-de-naissance` | Démarches et formulaires (E04) |

La liste exacte : `ddev drush migrate:messages scraped_node_page`.

## Limites connues

- **Tout est importé en `page`.** Le scraping ne dit pas le type d'origine : les comptes-rendus
  de conseil, portraits et points d'intérêt seront retypés par leurs épics (E07…).
- **Images, PDF et vidéos** ne sont pas encore des médias : les liens de documents pointent
  vers les fichiers du site actuel (`/download/file/…`, `/sites/default/files/…`).
- **Liens `/node/123`** du site actuel : conservés tels quels, à résoudre avec la base D10.
- **Fil d'Ariane** : Drupal construit le fil d'Ariane depuis l'URL ; les URL étant à plat,
  il faudra un fil d'Ariane basé sur le menu (E02, suite).
