# ADR 0001 — Socle Drupal 11, DDEV et configuration versionnée

- **Statut** : accepté
- **Date** : 2026-12-09

## Contexte

Le site actuel tourne sous Drupal 10.2 (thèmes custom `modulo`/`spe`, Paragraphs, Search API Solr).
Le projet de refonte démarre par le backend et la reprise de contenu ; le nouveau design (Figma) arrivera plus tard.
Plusieurs personnes travaillent sur le projet, sous Windows (WSL) et potentiellement macOS.

## Décision

- Nouvelle base **Drupal 11** via `drupal/recommended-project`, dépendances gérées par Composer (non versionnées).
- Environnement local commun **DDEV** (PHP 8.4, MariaDB 11.4, nginx).
- **Configuration versionnée** dans `config/sync/` (hors webroot) ; tout environnement s'installe avec
  `drush site:install --existing-config` et se met à jour avec `drush deploy`.
- `settings.php` versionné sans secret ; secrets via variables d'environnement ou `settings.local.php`.
- Branches `dev` → `staging` → `main` ; CI GitHub Actions (lint + installation depuis la config).

## Conséquences

- Un nouveau développeur obtient un site identique en une commande (`ddev setup`).
- Toute modification d'admin doit être exportée et committée, sinon elle est perdue au prochain `drush deploy`.
- La migration depuis le D10 se fera par des migrations custom (le module core `migrate_drupal` ne gère pas D10 comme source).
