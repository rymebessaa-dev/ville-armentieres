# Documentation projet

## Cadrage (BMAD)

| Document | Agent BMAD | Contenu |
|---|---|---|
| [Brief](initiative-refonte-drupal11/brief-refonte-site/brief-refonte-site.md) | Mary (Analyst) | Problème, solution, publics, critères de succès, périmètre |
| [PRD](initiative-refonte-drupal11/prd-refonte-site/prd-refonte-site.md) | John (PM) | OKRs, invariants, parcours, capacités, découpage en épics E01–E11 |
| [Architecture](initiative-refonte-drupal11/arch-spine-refonte-site/arch-spine-refonte-site.md) | Winston (Architect) | Décisions AD-1 à AD-11, conventions, stack, environnements |

BMAD est installé dans le dépôt (`.claude/skills/`, `_bmad/`). Dans Claude Code, ouvrir le projet et dire « bmad » pour être guidé.

| Dossier | Contenu |
|---|---|
| `docs/initiative-refonte-drupal11/` | Documents de cadrage et, à venir, les tickets d'épics et de stories |
| `docs/stories/` | Stories détaillées issues du découpage des épics |
| `docs/adr/` | Décisions d'architecture (Architecture Decision Records) |
| `docs/migration/` | Tableau de correspondance ancien site → nouveau modèle, inventaire des contenus |
| [`socle-modules.md`](socle-modules.md) | Modules contrib du socle et leur configuration |

## Roadmap

**Phase 1 — sans dépendance au design**

| Lot | Contenu |
|---|---|
| L0 Cadrage | Inventaire, audit du site D10, PRD, architecture |
| L1 Socle | Dépôt, DDEV, configuration, CI, modules de base |
| L2 Modèle de contenu | Types de contenus, taxonomies, médias, paragraphes |
| L3 Migration | Migrations D10 → D11, fichiers, redirections |
| L4 Fonctionnalités | Recherche, annuaires, agenda, formulaires, kiosque |
| L5 Back-office | Rôles, workflow éditorial, ergonomie |

**Phase 2 — après livraison du Figma**

| Lot | Contenu |
|---|---|
| L6 Design system | Tokens, composants SDC, mapping paragraphes |
| L7 Gabarits | Accueil, rubriques, fiches, listes |
| L8 Qualité | RGAA, performance, SEO, recette |
| L9 Mise en production | Delta de migration, bascule DNS, formation |
