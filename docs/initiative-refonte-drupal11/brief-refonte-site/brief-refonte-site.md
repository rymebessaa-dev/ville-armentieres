---
title: "Brief — Refonte du site de la Ville d'Armentières"
template: brief
label: "Product Brief"
version: 1.4.0
status: draft
created: "2026-12-09"
updated: "2026-12-09"
sources:
  - "https://www.ville-armentieres.fr/ (site public, sitemap.xml, analyse du 2026-12-09)"
  - "../../adr/0001-drupal-11-ddev-config-sync.md"
  - "../../adr/0002-strategie-url-a-plat.md"
---

# Brief — Refonte du site de la Ville d'Armentières

## Executive summary

La Ville d'Armentières commande la refonte de [ville-armentieres.fr](https://www.ville-armentieres.fr/), son site d'information et de services aux habitants. Le site actuel fonctionne sous Drupal 10.2 avec des thèmes développés sur mesure par un précédent prestataire. Il compte environ 1 020 pages publiques et se déclare lui-même « non conforme » en accessibilité.

Le projet reconstruit le site sur **Drupal 11** avec un modèle de contenu propre, puis reprend la totalité des contenus utiles **sans changer leurs adresses**. Le nouveau design (Figma, en cours chez le designer) s'appliquera ensuite sous forme de composants. Le travail est donc séquencé : socle, modèle et reprise de contenu d'abord, puis front.

La réussite se mesure en trois points : aucune page indexée perdue à la bascule, un site accessible et rapide, et une équipe communication capable de publier seule. Le parti pris technique est de rester au plus près de Drupal standard, pour que la Ville ne dépende plus d'un code sur mesure difficile à maintenir.

## Problem

- **Socle vieillissant et propriétaire.** Le site repose sur Drupal 10.2.12, une version mineure qui n'est plus maintenue [ASSUMPTION: fin de support de la branche 10.2 à confirmer sur drupal.org], et sur deux thèmes custom (`modulo`, `spe`). Toute évolution dépend du code d'un ancien prestataire.
- **Accessibilité.** Le pied de page renvoie vers une déclaration « Accessibilité non conforme ». Une collectivité est soumise à l'obligation d'accessibilité numérique (RGAA). [ASSUMPTION: niveau cible et calendrier de mise en conformité à confirmer avec la Ville]
- **Contenu qui a vieilli.** Sur 1 021 URL datées dans le sitemap, 134 n'ont pas été modifiées depuis 2022. On trouve aussi de nombreux doublons d'alias (`-0`, `-1`), signe de pages recréées plutôt que mises à jour.
- **Nouvelle identité visuelle.** Un nouveau design est en préparation. Le site actuel ne peut pas l'absorber sans réécrire ses thèmes.

## Solution

Un nouveau site Drupal 11, construit et livré en deux temps.

1. **Socle et contenu** (indépendant du design) : socle technique, modèle de contenu structuré (types de contenu, taxonomies, médias, composants de page), migration automatisée et rejouable depuis la base Drupal 10, conservation des URL avec redirections 301, recherche, annuaires, agenda, formulaires, workflow éditorial.
2. **Design et mise en ligne** (dès la livraison du Figma) : design system en composants Drupal (SDC) reliés aux composants de page, gabarits, audit d'accessibilité et de performance, recette par la Ville, dernière reprise des contenus et bascule.

Pour l'habitant, le site garde ses usages actuels : démarches, actualités, agenda, annuaires, kiosque, vie municipale. Il gagne en lisibilité, en accessibilité et en rapidité. Pour l'équipe communication, la contribution est plus guidée : composants de page, médiathèque, relecture avant publication, publication programmée.

## What makes it different

| Option | Pour | Contre |
|---|---|---|
| Garder le site actuel et le retoucher | Pas de migration | Dette du code sur mesure, ne résout pas l'accessibilité, ne porte pas le nouveau design |
| Mettre à jour le site actuel vers Drupal 11 | Pas de reprise de contenu | Conserve le modèle et les modules du précédent prestataire ; le nouveau design impose de toute façon de refaire les composants |
| **Nouveau Drupal 11 + migration (retenu)** | Socle propre et standard, modèle repensé, contenu repris automatiquement, URL conservées | Demande l'export de la base actuelle et un travail de correspondance champ par champ |

L'avantage réel tient à la méthode plus qu'à une fonctionnalité : la configuration est versionnée, les migrations sont rejouables jusqu'à la veille de la bascule, et la CI vérifie à chaque changement que le site s'installe à l'identique.

## Who it serves

- **Habitants** : en priorité ceux qui viennent faire une démarche (état civil, urbanisme, inscriptions) ou chercher une information pratique, souvent depuis un moteur de recherche et sur mobile. [ASSUMPTION: part du mobile à confirmer dans Matomo] Pour eux, un bon résultat est de trouver la bonne page du premier coup et de comprendre quoi faire.
- **Publics ciblés par le site actuel** : seniors, nouveaux habitants, familles, associations, commerçants, journalistes, visiteurs, personnes en situation de handicap. Ce sont les entrées « Je suis… » du site actuel.
- **Équipe communication et contributeurs des services** : ceux qui publient actualités, agenda et pages. Pour eux, un bon résultat est de publier sans aide technique, sans casser la mise en page.
- **Ville (DSI / direction)** : un site maintenable, hébergé chez l'hébergeur actuel, sans dépendance à un code propriétaire.

## Success criteria

- **Aucune URL perdue** : chaque URL du sitemap actuel répond à la bascule par la page équivalente (200) ou par une redirection 301.
- **Contenu repris** : tous les contenus retenus après l'audit sont migrés automatiquement, sans ressaisie manuelle hors exceptions listées.
- **Accessibilité** : un audit RGAA réalisé avant la mise en ligne, avec un taux de conformité qui atteint la cible fixée par la Ville. [ASSUMPTION: cible à définir, voir PRD]
- **Autonomie des contributeurs** : après formation, les contributeurs publient une actualité et un événement sans assistance.
- **Maintenabilité** : le site s'installe depuis la configuration versionnée, et les mises à jour de sécurité Drupal s'appliquent sans développement spécifique.

## Scope

**Dans la v1 (mise en ligne)**
- Reprise des grandes familles de contenus actuelles : pages et rubriques, actualités, agenda, démarches, annuaires (associations, commerçants), kiosque et publications, photothèque, vie municipale (élus, conseil municipal, actes, tribunes), offres d'emploi, grands projets, portraits.
- Conservation des URL et redirections, recherche, formulaires, workflow éditorial, nouveau design, accessibilité.

**Hors v1**
- Nouveaux services en ligne : les démarches restent sur les portails existants (`mesdemarches.ville-armentieres.fr`, Espace citoyens), le site ne fait qu'y mener.
- Site multilingue. [ASSUMPTION: le site actuel est monolingue français]
- Refonte éditoriale de fond. Le projet reprend et nettoie les contenus mais ne les réécrit pas.

**À décider** : reprise ou abandon des sondages et de la PWA présents sur le site actuel, et sort des contenus non modifiés depuis 2022.

## Vision

À terme, le socle permet d'ajouter des services sans refonte : nouveaux parcours par profil, mise en avant de l'agenda culturel, et ouverture de données (agenda, annuaires) à des partenaires. La Ville dispose d'un site qu'elle peut faire évoluer avec n'importe quel prestataire Drupal.
