# Ville d'Armentières — site Drupal 11

Refonte du site [ville-armentieres.fr](https://www.ville-armentieres.fr/) (Drupal 10.2 aujourd'hui) vers **Drupal 11**.

| | |
|---|---|
| CMS | Drupal 11 (`drupal/recommended-project`) |
| PHP | 8.4 |
| Base de données | MariaDB 11.4 |
| Environnement local | [DDEV](https://ddev.com) (Docker) |
| Outils | Drush 13, PHPCS (Drupal / DrupalPractice), PHPStan |

## Prérequis

- **Windows** : WSL 2 (Ubuntu) + Docker Desktop avec l'intégration WSL activée pour Ubuntu
  (*Settings → Resources → WSL integration*). Cloner le projet **dans le système de fichiers Linux**
  (`~/…`), pas sous `/mnt/c/…` : c'est beaucoup plus rapide.
- **macOS / Linux** : Docker (Docker Desktop, OrbStack ou Colima).
- [DDEV](https://ddev.readthedocs.io/en/stable/users/install/ddev-installation/) ≥ 1.25.
- Optionnel : `mkcert -install` pour un HTTPS local reconnu par le navigateur.

## Installation (première fois)

```bash
git clone https://github.com/rymebessaa-dev/ville-armentieres.git
cd ville-armentieres
git switch dev
ddev setup        # installe tout : dépendances, site, contenus importés, photos de la maquette
```

Le site est accessible sur **http://ville-armentieres.ddev.site** — `ddev drush uli` génère un lien de connexion admin.

`ddev setup` enchaîne :

1. `ddev start` et `ddev composer install` ;
2. l'installation du site depuis `config/sync` (**efface la base locale**) ;
3. l'import des pages du site actuel et des menus (`ddev drush migrate:import --tag=armentieres`) ;
4. la récupération des photos de la maquette d'Ophélie depuis la branche `Webdesign`
   (`ddev maquette-photos`), utilisées par la page d'accueil.

Pour mettre à jour un site déjà installé sans tout effacer : `ddev composer install && ddev drush deploy`
puis `ddev drush migrate:import --tag=armentieres --update`.

## Commandes du quotidien

| Besoin | Commande |
|---|---|
| Démarrer / arrêter | `ddev start` / `ddev stop` |
| Se connecter en admin | `ddev drush uli` |
| Après un `git pull` | `ddev composer install && ddev drush deploy` |
| Exporter la config après un changement dans l'admin | `ddev drush config:export -y` |
| Ajouter un module | `ddev composer require drupal/<module>` puis `ddev drush en <module>` puis `ddev drush cex -y` |
| Vider les caches | `ddev drush cr` |
| Vérifier le code | `ddev composer lint` |
| Lancer les tests unitaires | `ddev composer test` |
| Importer le contenu scrapé | `ddev drush migrate:import --tag=scraped` ([détails](docs/migration/contenu-scrape.md)) |
| Sauvegarder / restaurer sa base locale | `ddev snapshot` / `ddev snapshot restore` |

## Structure

```
.ddev/                 Configuration DDEV (+ commande `ddev setup`)
.github/               CI, modèles d'issues/PR, Dependabot
config/sync/           Configuration Drupal exportée — source de vérité
docs/                  Cadrage, architecture, stories (BMAD), décisions (ADR)
private/               Fichiers privés Drupal (non versionnés)
recipes/custom/        Recipes Drupal propres au projet
web/                   Racine web
  modules/custom/      Modules développés pour le projet
  themes/custom/       Thème du projet (composants SDC — phase 2)
  sites/default/       settings.php versionné, sans secret
```

Les dossiers `vendor/`, `web/core/`, `web/modules/contrib/` et `web/themes/contrib/` sont installés
par Composer et **ne sont pas versionnés**.

## Branches et environnements

| Branche | Rôle | Environnement |
|---|---|---|
| `main` | Production — uniquement via PR depuis `staging` | prod |
| `staging` | Recette client — via PR depuis `dev` | staging |
| `dev` | Intégration continue de l'équipe — branche par défaut | dev |

On ne pousse jamais directement sur `main` ni `staging`. Tout le détail (nommage des branches,
commits, revue, gestion de la config) est dans [CONTRIBUTING.md](CONTRIBUTING.md).

## Configuration et secrets

- `settings.php` est versionné et **ne contient aucun secret**.
- Les valeurs propres à un environnement vont dans `web/sites/default/settings.local.php` (ignoré par git)
  ou dans des variables d'environnement : `DRUPAL_HASH_SALT`, `DRUPAL_ENV` (`local|dev|staging|prod`).
- Ne jamais committer de dump de base (`*.sql`) ni le dossier `files/`.
