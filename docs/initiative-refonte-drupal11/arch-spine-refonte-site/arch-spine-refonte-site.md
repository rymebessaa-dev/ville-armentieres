---
title: "Architecture — Refonte du site de la Ville d'Armentières"
template: arch-spine
label: "Architecture Spine"
version: 1.0.0
status: draft
created: "2026-12-09"
updated: "2026-12-09"
sources:
  - "../prd-refonte-site/prd-refonte-site.md"
  - "../initiative-refonte-drupal11.md"
  - "../../adr/0001-drupal-11-ddev-config-sync.md"
  - "../../adr/0002-strategie-url-a-plat.md"
  - "../../socle-modules.md"
  - "../../../composer.lock"
---

# Architecture — Refonte du site de la Ville d'Armentières

## Table of Contents

- [Context and inherited invariants](#context-and-inherited-invariants)
- [Coupling radar](#coupling-radar)
- [Design paradigm and boundaries](#design-paradigm-and-boundaries)
- [Invariants and decisions](#invariants-and-decisions) : AD-1 à AD-11
- [Consistency conventions](#consistency-conventions)
- [Stack](#stack)
- [Structural seed and operations](#structural-seed-and-operations)
- [Contract index](#contract-index)
- [Capability map](#capability-map)
- [Explicitly deferred decisions](#explicitly-deferred-decisions)
- [Open questions](#open-questions)

## Context and inherited invariants

Cette architecture sert le [PRD de la refonte](../prd-refonte-site/prd-refonte-site.md) et l'[initiative](../initiative-refonte-drupal11.md). Il n'y a pas d'architecture d'entreprise parente.

| Hérité du PRD | Contrainte pour l'architecture |
|---|---|
| **URL préservées (OKR-1)** : Passable 98 %, Good 100 % | Alias repris tels quels, redirections 301 (AD-3) |
| **Contenu repris (OKR-2)** : Passable 95 %, Good 99 % | Migration automatisée et rejouable (AD-2, AD-8) |
| **Conformité RGAA (OKR-3)** : Passable 75 %, Good 90 % | Thème en composants, contenu sans mise en page (AD-5) |
| **Vitesse perçue (OKR-4)** : LCP p75 mobile, Passable < 4 s, Good < 2,5 s | Cache de page, styles d'image, pas de JS lourd (AD-5, AD-9) |
| **URL conservées (INV-1)**, **Configuration versionnée (INV-2)**, **Déploiement fidèle (INV-3)**, **Migrations rejouables (INV-4)**, **Contenu sans mise en page (INV-5)**, **Fichiers en médias (INV-6)**, **Aucun secret (INV-7)**, **Accessibilité (INV-8)** | Repris dans les AD-n ci-dessous |

**Conventions existantes ratifiées** (le dépôt est déjà amorcé par S1.1 et S1.3) : `drupal/recommended-project`, configuration dans `config/sync`, `settings.php` sans secret, module `armentieres_core`, CI GitHub Actions, branches `dev` → `staging` → `main`.

## Coupling radar

Points transverses tirés des notes « Saved for this epic » et du modèle commun du PRD :

| Signal | Épics touchés | Traité par |
|---|---|---|
| Type **Lieu** partagé (événement, démarche, annuaire, équipement) | E03, E04, E05 | AD-6 |
| Taxonomies **Thématique** et **Profil** communes à tous les types | E02–E07 | AD-6 |
| Médias réutilisés partout (images, PDF du kiosque) | E02–E07 | AD-7 |
| Chaîne de migration commune (source, fichiers, alias, mapping) | E02–E07, E11 | AD-8 |
| Composants de page partagés entre types | E02–E07, E10 | AD-4, AD-5 |
| Recherche indexant tous les types | E08 | AD-10 |
| Hébergement chez l'hébergeur actuel | E01, E11 | AD-9 |

## Design paradigm and boundaries

**Paradigme :** un monolithe Drupal standard, piloté par la configuration. Pas de découplage (headless) : le rendu se fait côté serveur avec Twig et des composants SDC. Le code sur mesure reste minimal et isolé dans des modules `armentieres_*`.

| Couche | Rôle | Emplacement |
|---|---|---|
| Modèle de contenu | Types, champs, taxonomies, médias, paragraphes | `config/sync` |
| Logique métier transverse | Hooks, services communs | `web/modules/custom/armentieres_core` |
| Migration | Sources, plugins de process, définitions | `web/modules/custom/armentieres_migrate` |
| Présentation | Thème, composants SDC, modes d'affichage | `web/themes/custom/armentieres` (phase 2) |
| Contribution | Workflow, rôles, Gin | `config/sync` |

**Propriété des entités :** Drupal 11 est le système de référence de tous les noms communs du PRD. La base Drupal 10 n'est lue qu'en source de migration et n'est jamais écrite.

**Auth et audit :** comptes Drupal locaux, révisions de contenu activées sur tous les types, journal `dblog` en dev et `syslog` en production [ASSUMPTION: selon l'hébergeur].

**Mesure des OKRs :** Matomo pour les 404 et l'usage, rapport `drush migrate:status` pour OKR-2, crawl de la liste des URL pour OKR-1.

```mermaid
flowchart TB
  Theme["Thème armentieres (SDC)"] --> Display["Modes d'affichage"]
  Display --> Model["Modèle de contenu (config/sync)"]
  Core["armentieres_core"] --> Model
  Migrate["armentieres_migrate"] --> Model
  Migrate -. "lecture seule" .-> D10[(Base Drupal 10)]
  Model --> Drupal["Drupal 11 core + contrib"]
```

## AI and probabilistic boundaries
<!-- settled out: le site n'utilise aucun composant d'IA ou probabiliste -->

## Invariants and decisions

### AD-1 — Drupal 11 standard, configuration versionnée [ADOPTED]
- **Binds:** all
- **Prevents:** des réglages faits en production et perdus au déploiement suivant.
- **Rule:** Chaque épic livre ses changements de structure dans `config/sync`. Le déploiement exécute `drush deploy`.
- **Why:** [ADR 0001](../../adr/0001-drupal-11-ddev-config-sync.md) ; satisfait INV-2 et INV-3.

### AD-2 — Nouvelle base et migration, pas de mise à jour en place [ADOPTED]
- **Binds:** E02–E07, E11
- **Prevents:** l'héritage des modules et du modèle du précédent prestataire.
- **Rule:** Les épics construisent le modèle cible dans Drupal 11. Les migrations Migrate Plus lisent la base Drupal 10 et alimentent ce modèle.
- **Why:** le nouveau design impose de refaire les composants ; le module core `migrate_drupal` ne prend pas Drupal 10 en source.

### AD-3 — URL à plat et redirections [ADOPTED]
- **Binds:** E02–E08, E11
- **Prevents:** une perte d'URL qui violerait INV-1 et OKR-1.
- **Rule:** Chaque migration reprend l'alias source tel quel. Pathauto ne régénère pas l'alias d'un contenu migré.
- **Why:** [ADR 0002](../../adr/0002-strategie-url-a-plat.md).

### AD-4 — Paragraphs pour composer les pages
- **Binds:** E02–E07, E10
- **Prevents:** deux épics qui composeraient leurs pages avec des outils différents (Paragraphs, Layout Builder, HTML libre).
- **Rule:** Les types de contenu composés utilisent un champ unique de paragraphes. Les épics n'activent pas Layout Builder sur les contenus.
- **Why:** le site actuel utilise déjà Paragraphs (correspondance directe à la migration) ; Paragraphs encadre la contribution mieux que Layout Builder.

### AD-5 — Présentation en composants, contenu sans mise en page
- **Binds:** all
- **Prevents:** du balisage de présentation stocké dans le contenu, qui casserait le nouveau design et l'accessibilité.
- **Rule:** Le thème rend chaque paragraphe par un composant SDC. Les formats de texte des contributeurs n'autorisent ni style ni classe en ligne.
- **Why:** satisfait INV-5 et INV-8 ; le design arrive après le contenu.

### AD-6 — Référentiels partagés : Lieu, Thématique, Profil
- **Binds:** E03, E04, E05, E07, E08
- **Prevents:** trois versions incompatibles d'un lieu ou d'une thématique selon l'épic.
- **Rule:** Le type de contenu `place` porte les adresses et coordonnées. Les vocabulaires `theme` et `audience` sont partagés par tous les types.
- **Why:** un événement, une démarche et une fiche annuaire référencent les mêmes équipements.

### AD-7 — Tout fichier est un média
- **Binds:** all
- **Prevents:** des champs fichier directs non réutilisables et sans point focal.
- **Rule:** Les champs d'image et de document référencent une entité Média. La migration crée les médias avant les contenus.
- **Why:** satisfait INV-6.

### AD-8 — Chaîne de migration commune
- **Binds:** E02–E07, E11
- **Prevents:** des migrations incompatibles entre domaines (fichiers dupliqués, mappings orphelins).
- **Rule:** Toutes les migrations appartiennent au groupe `armentieres` et lisent la connexion `migrate` de `settings.local.php`. L'ordre est fixe : utilisateurs, termes, fichiers, médias, lieux, contenus, menus, redirections.
- **Why:** satisfait INV-4 ; le delta final de la bascule rejoue la même chaîne.

### AD-9 — Environnements chez l'hébergeur actuel [ADOPTED]
- **Binds:** E01, E11
- **Prevents:** des écarts de version entre local, recette et production.
- **Rule:** Chaque environnement exécute la version PHP et MariaDB fixée dans `## Stack`. Le déploiement exécute `composer install --no-dev` puis `drush deploy`.
- **Why:** choix de la Ville (hébergeur actuel). [ASSUMPTION: l'hébergeur accepte PHP 8.4 et MariaDB 11.4, voir OQ-3 du PRD]

### AD-10 — Search API comme couche de recherche unique
- **Binds:** E03, E05, E06, E08
- **Prevents:** des listes et une recherche construites sur des moteurs différents.
- **Rule:** Les listes filtrées et la recherche globale passent par Search API et Facets. Le backend (base de données ou Solr) est un réglage de serveur.
- **Why:** le choix du backend dépend de l'hébergeur (OQ-3) ; Search API permet de le changer sans toucher aux vues.

### AD-11 — Site monolingue français
- **Binds:** all
- **Prevents:** l'ajout de modules de traduction de contenu sans besoin.
- **Rule:** Le site stocke tout contenu en `fr`. Les épics n'activent pas `content_translation`.
- **Why:** [ASSUMPTION: le site actuel est monolingue, voir le périmètre du PRD]

## Consistency conventions

| Sujet | Convention |
|---|---|
| Noms machine | Anglais, `snake_case` : `news`, `event`, `procedure`, `directory_entry`, `place`, `page` ; champs `field_<nom>` |
| Libellés | Français, visibles des contributeurs |
| Modules custom | Préfixe `armentieres_` |
| Migrations | ID `d10_<entité>_<bundle>` (ex. `d10_node_news`), groupe `armentieres` |
| Composants SDC | `armentieres:<composant>`, un composant par type de paragraphe |
| Dates | Stockage UTC ; affichage `Europe/Paris` ; format `d/m/Y` |
| Textes | `basic_html` pour les contributeurs ; `full_html` réservé aux administrateurs |
| Images | Toujours via un style d'image ; jamais l'original |
| Configuration | Toute modification exportée et commitée avec le code qui l'utilise |
| Commits / branches | Voir [CONTRIBUTING.md](../../../CONTRIBUTING.md) |

## Stack

Versions vérifiées dans le projet (`composer.lock`, `.ddev/config.yaml`) au 2026-12-09.

| Name | Version |
|---|---|
| Drupal core | 11.4.14 |
| PHP | 8.4 |
| MariaDB | 11.4 |
| Drush | 13.8.1 |
| DDEV (local) | 1.25.6 |
| Gin | 5.0.16 |
| Paragraphs | 1.23.0 |
| Migrate Plus / Migrate Tools | 6.0.11 / 6.1.5 |
| Pathauto / Redirect | 1.16.0 / 1.13.0 |
| Metatag / Simple XML Sitemap | 2.2.8 / 4.2.3 |
| Linkit / Focal Point / Scheduler | 7.0.19 / 2.1.3 / 2.3.1 |

Les modules contrib listés viennent de S1.3 ([PR #2](https://github.com/rymebessaa-dev/ville-armentieres/pull/2)). Search API, Facets, Webform et Geofield/Leaflet seront ajoutés par les épics qui en ont besoin (E04, E05, E08).

## Structural seed and operations

| Environnement | Branche | Hébergement | Déploiement |
|---|---|---|---|
| local | toute branche | DDEV | `ddev setup`, `ddev drush deploy` |
| dev | `dev` | hébergeur actuel [ASSUMPTION] | automatique après fusion |
| staging | `staging` | hébergeur actuel [ASSUMPTION] | automatique après fusion, recette Ville |
| prod | `main` | hébergeur actuel | après PR `staging → main` et tag |

**Enveloppe opérationnelle :**
- Sauvegardes quotidiennes de la base et des fichiers. [ASSUMPTION: fournies par l'hébergeur, voir OQ-3 du PRD]
- Cache de page Drupal activé pour les anonymes.
- Mises à jour de sécurité Drupal appliquées sous 7 jours via Dependabot et une PR. [ASSUMPTION: délai à valider]
- Aucune dépendance facturée à l'usage.

**Barrières avant mise en ligne :**
- CI verte.
- Crawl OKR-1 au moins Good sur staging.
- Audit RGAA au moins Passable.
- Rapport de migration au moins Passable.

**Arborescence :**

```
config/sync/                       configuration (AD-1)
web/modules/custom/armentieres_core/
web/modules/custom/armentieres_migrate/   migrations (AD-8)
web/themes/custom/armentieres/            thème SDC (AD-5, phase 2)
docs/migration/                    correspondances ancien → nouveau
```

```mermaid
erDiagram
  NODE ||--o{ PARAGRAPH : "field_components"
  NODE }o--o{ MEDIA : "field_image, field_documents"
  NODE }o--o{ TERM_THEME : "field_theme"
  NODE }o--o{ TERM_AUDIENCE : "field_audience"
  NODE }o--o| PLACE : "field_place"
  PLACE ||--|| GEOLOCATION : "field_location"
  NODE ||--o{ REDIRECT : "ancienne URL"
```

## Contract index

| Contrat | Statut | Épic propriétaire | Emplacement |
|---|---|---|---|
| Tableau de correspondance D10 → D11 | à créer | E02 (structure), chaque épic (son domaine) | `docs/migration/correspondance.md` |
| Modèle de contenu (types, champs) | à créer | E02 | `docs/modele-contenu.md` |
| Catalogue des composants (paragraphe ↔ SDC ↔ Figma) | à créer | E02, E10 | `docs/composants.md` |

## Capability map

| Épic | Emplacement | AD-n / conventions |
|---|---|---|
| E01 Socle et environnements | `.ddev/`, `.github/`, `web/sites/default/` | AD-1, AD-9 |
| E02 Pages et navigation | `config/sync`, `armentieres_migrate` | AD-3, AD-4, AD-7, AD-8 |
| E03 Actualités et agenda | `config/sync`, `armentieres_migrate` | AD-3, AD-6, AD-8, AD-10 |
| E04 Démarches et formulaires | `config/sync`, `armentieres_migrate` | AD-3, AD-6, AD-8 |
| E05 Annuaires | `config/sync`, `armentieres_migrate` | AD-6, AD-8, AD-10 |
| E06 Publications et médias | `config/sync`, `armentieres_migrate` | AD-7, AD-8 |
| E07 Vie municipale | `config/sync`, `armentieres_migrate` | AD-3, AD-8 |
| E08 Trouvabilité | `config/sync` | AD-3, AD-10 |
| E09 Contribution | `config/sync`, `armentieres_core` | AD-1, AD-5 |
| E10 Design system et gabarits | `web/themes/custom/armentieres` | AD-4, AD-5 |
| E11 Qualité et bascule | `armentieres_migrate`, `docs/` | AD-3, AD-8, AD-9 |

## Explicitly deferred decisions

| Décision reportée | Épic | Déclencheur |
|---|---|---|
| Liste des types de paragraphes et leurs champs | E02 | Inventaire du site actuel + liste des composants Figma (OQ-9) |
| Backend de recherche (base de données ou Solr) | E08 | Réponse de l'hébergeur (OQ-3) |
| Module de géolocalisation et fond de carte | E05 | Début d'E05 |
| Styles d'image et recadrages | E10 | Livraison du Figma |
| Gestion des formulaires (Webform ou core) | E04 | Inventaire des formulaires actuels |
| Pipeline de déploiement vers l'hébergeur | E01 | Accès à l'hébergeur |
| Module `redirect_404` et suivi des 404 | E11 | Bascule |

## Open questions

- L'hébergeur accepte-t-il PHP 8.4 et MariaDB 11.4, et fournit-il Solr ? Réponse attendue de l'hébergeur ; bloque E01 et E08.
- La base Drupal 10 peut-elle être fournie en copie lisible par la migration ? Réponse attendue de la Ville ou du prestataire actuel ; bloque E02 à E07.
- Faut-il désinstaller Layout Builder, activé par le profil d'installation ? À trancher par l'équipe projet pendant E02.
