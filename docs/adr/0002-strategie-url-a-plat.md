# ADR 0002 — URL à plat et redirections automatiques

- **Statut** : accepté
- **Date** : 2026-12-09

## Contexte

Les ~1 020 URL du site actuel sont toutes « à plat » (`/carte-didentite`, `/la-fete-des-nieulles`),
sans rubrique dans le chemin, et conservent les articles (le, la, des…). Elles sont indexées
par les moteurs de recherche et partagées (journal municipal, réseaux sociaux, sites partenaires).

## Décision

- Motif Pathauto par défaut des contenus : `/[node:title]`, sans préfixe de rubrique.
- Pas de suppression des mots courants (`ignore_words` vide), translittération des accents.
- Lors de la migration, **l'alias existant est repris tel quel** (y compris les suffixes `-0`, `-1`) ;
  Pathauto ne le régénère pas pour les contenus migrés.
- Quand un alias change, le nouvel alias remplace l'ancien et **Redirect crée automatiquement une 301**.
- Les alias doublons (`-0`, `-1`) pourront être nettoyés après la bascule, chaque changement
  produisant une redirection.

## Conséquences

- Aucune perte de référencement à la mise en production : les URL restent identiques.
- Les URL ne reflètent pas l'arborescence ; le fil d'Ariane et le menu portent la hiérarchie.
- Deux contenus de même titre obtiennent un suffixe (`-0`) : à surveiller en contribution.
