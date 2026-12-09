# Contribuer

## Workflow git

```
feature/S2.1-types-de-contenu ─┐
fix/S3.4-liens-menus ──────────┼─► dev ──► staging ──► main ──► tag vX.Y.Z
chore/maj-drupal-11-5 ─────────┘                        ▲
hotfix/formulaire-contact ──────────────────────────────┘ (puis report sur staging et dev)
```

1. Partir de `dev` à jour : `git switch dev && git pull`.
2. Créer une branche : `git switch -c feature/S2.1-types-de-contenu`.
3. Développer, exporter la config (`ddev drush cex -y`), committer.
4. Ouvrir une **Pull Request vers `dev`**, remplir le modèle, demander une relecture.
5. La CI doit être verte. Fusion en **squash** une fois la PR approuvée.
6. Livraison en recette : PR `dev → staging` (merge commit). Mise en production : PR `staging → main` puis tag.

### Nommage des branches

| Préfixe | Usage |
|---|---|
| `feature/<story>-<slug>` | Nouvelle fonctionnalité (ex. `feature/S4.2-annuaire-carte`) |
| `fix/<story>-<slug>` | Correction sur `dev` |
| `migration/<slug>` | Scripts de reprise de contenu |
| `chore/<slug>` | Mises à jour, outillage, CI |
| `docs/<slug>` | Documentation |
| `hotfix/<slug>` | Correction urgente partant de `main` |

### Messages de commit

Format [Conventional Commits](https://www.conventionalcommits.org/fr/) en français :

```
feat(contenu): ajouter le type de contenu Démarche
fix(migration): conserver les alias d'URL des actualités
config: activer le module pathauto
chore(deps): mettre à jour drupal/core 11.4.15
```

Types : `feat`, `fix`, `config`, `migration`, `refactor`, `test`, `docs`, `chore`, `ci`.

## Gestion de la configuration Drupal

La configuration dans `config/sync/` est la **source de vérité**. Toute modification faite dans
l'interface d'administration doit être exportée et committée :

```bash
ddev drush cex -y
git add config/sync && git status   # vérifier qu'on ne commit que ses propres changements
```

Après un `git pull` ou un changement de branche :

```bash
ddev composer install
ddev drush deploy     # updatedb + config:import + cache:rebuild
```

En cas de conflit sur un fichier de `config/sync`, garder la version de `dev`, réimporter
(`ddev drush cim -y`), refaire sa modification dans l'interface puis réexporter.

## Ajouter un module contrib

```bash
ddev composer require drupal/pathauto
ddev drush en pathauto -y
ddev drush cex -y
git add composer.json composer.lock config/sync
```

Ne jamais modifier les fichiers de `web/core` ou `web/modules/contrib` : utiliser un patch
déclaré dans `composer.json` (`cweagans/composer-patches`).

## Qualité

Avant d'ouvrir une PR :

```bash
ddev composer lint   # PHPCS (Drupal + DrupalPractice) + PHPStan sur le code custom
```

La CI GitHub Actions rejoue ces contrôles et vérifie que le site **s'installe depuis la config**.

## Stories

Chaque développement correspond à une issue GitHub (modèle « Story ») référencée dans la branche
et la PR (`Closes #12`). Les documents de cadrage BMAD (brief, PRD, architecture, stories) vivent dans `docs/`.
