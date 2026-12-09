---
title: "PRD — Refonte du site de la Ville d'Armentières sous Drupal 11"
template: prd
label: "Initiative PRD"
version: 1.5.0
status: draft
created: "2026-12-09"
updated: "2026-12-09"
sources:
  - "../brief-refonte-site/brief-refonte-site.md"
  - "../initiative-refonte-drupal11.md"
  - "../../adr/0001-drupal-11-ddev-config-sync.md"
  - "../../adr/0002-strategie-url-a-plat.md"
  - "../../socle-modules.md"
  - "https://www.ville-armentieres.fr/ (site public, sitemap.xml, analyse du 2026-12-09)"
---

# PRD — Refonte du site de la Ville d'Armentières sous Drupal 11

## Table of Contents

- [Problem and users](#problem-and-users) : pourquoi, pour qui
- [OKRs](#okrs) : comment on juge la livraison
- [Scope and non-goals](#scope-and-non-goals) : dedans, plus tard, jamais ; ce qui change par rapport au site actuel
- [Invariants](#invariants) : règles que tout épic respecte
- [Shared nouns and seams](#shared-nouns-and-seams) : vocabulaire commun, systèmes externes
- [Journeys](#journeys) : parcours de bout en bout
- [Capabilities Matrix](#capabilities-matrix) : capacités, épics et objectifs
- [Epic map](#epic-map) : découpage en épics
- [Deferred decisions and risks](#deferred-decisions-and-risks) : questions ouvertes, risques

## Problem and users

Ce document sert de contrat aux épics de la refonte. Il s'adresse à l'équipe projet, à l'architecte et aux agents de développement. Il s'appuie sur le [brief](../brief-refonte-site/brief-refonte-site.md) et sur l'analyse du site public.

**Changement d'un produit existant.** Le site actuel (Drupal 10.2, environ 1 020 URL, thèmes custom) reste la référence de ce que les habitants utilisent aujourd'hui. Le projet reconstruit le site sur Drupal 11, reprend son contenu et applique ensuite un nouveau design. Ce design n'est pas encore livré.

**Qui a le problème le plus fort.** L'habitant qui arrive depuis un moteur de recherche pour une démarche est le plus exposé : une URL cassée ou une page inaccessible le bloque. Viennent ensuite les contributeurs, qui publient aujourd'hui avec un outil dont la mise en page dépend d'un thème sur mesure. La Ville, enfin, dépend d'un code qu'elle ne maîtrise pas.

**Pourquoi maintenant.** Un nouveau design est en préparation, le socle 10.2 doit de toute façon évoluer, et l'accessibilité est déclarée non conforme.

**Non-utilisateurs.** Les démarches en ligne elles-mêmes restent sur les portails existants (`mesdemarches.ville-armentieres.fr`, Espace citoyens) : le site informe et oriente, il ne traite pas les dossiers.

## OKRs

Toutes les bandes ci-dessous sont **des propositions à valider par la Ville** [ASSUMPTION: aucune n'a encore été arbitrée].

**Objectif 1 — Basculer sans rien perdre.** Les habitants et les moteurs de recherche retrouvent tout ce qui existait.

| ID | Mesure | Aujourd'hui | Passable | Good | Excellent | Mesure en production | Épics |
|---|---|---|---|---|---|---|---|
| **OKR-1 — URL préservées** | % des URL du sitemap actuel qui répondent 200 ou 301 vers une page équivalente | 100 % (référence) | 98 % | 100 % | 100 %, sans chaîne de redirection | Crawl de la liste des URL actuelles, à J0 puis J+7 | E03–E08, E11 |
| **OKR-2 — Contenu repris** | % des contenus retenus après audit migrés sans ressaisie | — | 95 % | 99 % | 100 % | Rapport de migration (compte source / compte cible par type) | E03–E07 |

**Objectif 2 — Un site accessible et rapide.**

| ID | Mesure | Aujourd'hui | Passable | Good | Excellent | Mesure en production | Épics |
|---|---|---|---|---|---|---|---|
| **OKR-3 — Conformité RGAA** | Taux de conformité de l'audit RGAA sur l'échantillon de pages | « Non conforme » (déclaration actuelle) | 75 % | 90 % | 100 % | Audit RGAA avant mise en ligne | E10, E11 |
| **OKR-4 — Vitesse perçue** | LCP au 75e centile, sur mobile | Inconnu [ASSUMPTION: à mesurer sur le site actuel] | < 4 s | < 2,5 s | < 1,8 s | Mesure terrain (CrUX ou équivalent) à J+28 | E10, E11 |

**Objectif 3 — Des contributeurs autonomes.**

| ID | Mesure | Aujourd'hui | Passable | Good | Excellent | Mesure en production | Épics |
|---|---|---|---|---|---|---|---|
| **OKR-5 — Publication sans aide** | % des contributeurs formés qui publient une actualité et un événement sans assistance | — | 70 % | 90 % | 100 % | Test de prise en main en fin de formation | E09, E10 |

**Contre-mesures**
- Le nombre de 404 dans Matomo pendant les 30 jours après la bascule garde **OKR-1** honnête : une redirection vers l'accueil compterait comme une 301 mais reste un échec.
- Le nombre de contenus exclus de la migration garde **OKR-2** honnête : on ne gonfle pas le taux en excluant trop de contenus à l'audit.

## Scope and non-goals

**Dans cette initiative**
- Socle Drupal 11, environnements, CI (en partie livré : S1.1, S1.3).
- Modèle de contenu et migration automatisée de toutes les familles de contenus actuelles.
- Conservation des URL, redirections, sitemap, métadonnées.
- Recherche, listes et filtres (actualités, agenda, annuaires, kiosque, photothèque).
- Formulaires (contact, signalement, subventions, annuaire).
- Workflow éditorial, rôles, médiathèque.
- Design system et gabarits à partir du Figma, audit RGAA, performance, recette, bascule.

**Plus tard** (ce qui le ferait entrer)
- Ouverture de données (agenda, annuaires) : demande d'un partenaire identifié.
- Parcours par profil enrichis : retour d'usage après la mise en ligne.
- Nettoyage des alias doublons (`-0`, `-1`) : après la bascule, quand les redirections sont stabilisées.

**Jamais dans cette initiative**
- Traitement des démarches en ligne (les portails existants restent la référence).
- Réécriture éditoriale des contenus.
- Site multilingue [ASSUMPTION: le site actuel est monolingue].

**Ce qui change par rapport au site actuel**

| Reste identique | Change | S'ajoute | Ne doit pas changer |
|---|---|---|---|
| Familles de contenus, entrées « Je suis… », liens vers les portails | Socle (D10.2 → D11), modèle de contenu, thème et design, back-office (Gin) | Workflow de relecture, publication programmée, médiathèque avec point focal, CI | Adresses des pages, fichiers PDF téléchargeables, liens profonds depuis le journal municipal et les réseaux sociaux |

**Ce dont les habitants dépendent sans que ce soit écrit nulle part** [ASSUMPTION: à vérifier dans Matomo] : les liens directs vers des PDF dans `/sites/default/files/…`, les QR codes imprimés qui pointent vers des pages précises, et les liens `/download/file/…` du kiosque.

**Le périmètre est-il réaliste ?** Il est ambitieux pour une petite équipe sans échéance fixée. Si une date est imposée, je propose de reporter E06 (photothèque seulement, kiosque conservé), d'enrichir les parcours par profil plus tard, et de traiter les contenus non modifiés depuis 2022 par archivage plutôt que par migration. La décision revient à la Ville.

## Invariants

- **INV-1 — URL conservées :** IF une ancienne URL publique ne mène plus à son contenu, THEN le site shall rediriger en 301 vers le contenu équivalent.
- **INV-2 — Configuration versionnée :** Le dépôt shall contenir toute la configuration Drupal dans `config/sync`.
- **INV-3 — Déploiement fidèle :** IF la configuration d'un environnement diffère de `config/sync` après déploiement, THEN la CI shall bloquer la livraison.
- **INV-4 — Migrations rejouables :** Chaque migration shall pouvoir être rejouée sans créer de doublon.
- **INV-5 — Contenu sans mise en page :** Les champs de contenu shall stocker du contenu structuré sans balisage de mise en page.
- **INV-6 — Fichiers en médias :** Le site shall gérer chaque image et document téléversé comme une entité Média.
- **INV-7 — Aucun secret ni donnée réelle dans le dépôt :** IF un commit contient un secret, un dump de base ou des fichiers téléversés, THEN la relecture de PR shall le refuser.
- **INV-8 — Accessibilité :** Chaque gabarit shall atteindre la bande Passable de **Conformité RGAA (OKR-3)** avant d'entrer en recette.

## Shared nouns and seams

| Nom | Ce que c'est | États principaux | Système de référence |
|---|---|---|---|
| **Contenu** | Une page publiée (nœud Drupal) d'un type donné | brouillon, à relire, publié, archivé | Drupal 11 (Drupal 10 jusqu'à la bascule) |
| **Composant** | Un bloc de mise en page dans un contenu (paragraphe) | — | Drupal 11 |
| **Média** | Image, document, vidéo distante, audio | publié, dépublié | Drupal 11 |
| **Thématique** | Classement transversal (culture, sport, solidarité…) | — | Drupal 11 (taxonomie) |
| **Profil** | Public cible (« Je suis senior », « nouvel habitant »…) | — | Drupal 11 (taxonomie) |
| **Lieu** | Équipement ou adresse (médiathèque, Calyssia, mairie…) | — | Drupal 11 |
| **Alias d'URL** | Adresse publique d'un contenu | actif, remplacé (→ redirection) | Drupal 11 (Pathauto, Redirect) |
| **Redirection** | Lien 301 d'une ancienne adresse vers la nouvelle | — | Drupal 11 (Redirect) |
| **Contributeur** | Compte du back-office et son rôle | actif, bloqué | Drupal 11 |
| **Correspondance de migration** | Lien ID source D10 → ID cible D11 | importé, à mettre à jour, en échec | Tables de mapping Migrate |

```mermaid
erDiagram
  CONTENU ||--o{ COMPOSANT : "est composé de"
  CONTENU }o--o{ MEDIA : "utilise"
  CONTENU }o--o{ THEMATIQUE : "classé dans"
  CONTENU }o--o{ PROFIL : "cible"
  CONTENU }o--o| LIEU : "se déroule à / concerne"
  CONTENU ||--o{ ALIAS_URL : "est servi à"
  ALIAS_URL ||--o{ REDIRECTION : "remplace"
  CONTENU ||--|| CORRESPONDANCE_MIGRATION : "provient de"
```

```mermaid
stateDiagram-v2
  [*] --> Brouillon
  Brouillon --> A_relire
  A_relire --> Brouillon
  A_relire --> Publie
  Publie --> Archive
  Archive --> Brouillon
```

**Interfaces avec l'extérieur**

| Système | Ce qui transite | Propriétaire de l'autre côté |
|---|---|---|
| Base et fichiers Drupal 10 actuels | Contenus, médias, menus, alias (lecture seule, pour la migration) | Ville / prestataire actuel |
| Hébergeur actuel | Environnements, base, fichiers, sauvegardes, éventuellement Solr | Hébergeur (contrat Ville) |
| DNS `ville-armentieres.fr` | Bascule du domaine | DSI de la Ville |
| Portails de démarches (`mesdemarches…`, Espace citoyens) | Liens sortants uniquement | Éditeurs des portails |
| Calameo, YouTube | Intégrations (kiosque, vidéos) | Plateformes tierces |
| Matomo | Statistiques de fréquentation | Ville |

```mermaid
flowchart LR
  D10[(Drupal 10 actuel)] -- "contenus, fichiers (migration)" --> D11[Drupal 11]
  D11 -- "liens" --> Portails[Portails de démarches]
  D11 -- "intégrations" --> Tiers[Calameo / YouTube]
  D11 -- "statistiques" --> Matomo
  DNS[DNS Ville] -- "bascule" --> D11
  Hebergeur[Hébergeur actuel] -. "héberge" .-> D11
```

## Journeys

| ID | Qui | Point de départ | Étapes (capacités) | Ce qu'il obtient | Épics |
|---|---|---|---|---|---|
| **UJ-1 — Faire une démarche** | Une habitante qui renouvelle sa carte d'identité | Résultat Google vers une ancienne URL | URL conservée → fiche démarche → pièces et lieu → lien vers le portail | Elle sait quoi apporter et prend rendez-vous | E04, E08 |
| **UJ-2 — Sortir ce week-end** | Une famille | Accueil ou agenda | Agenda filtré par date et thématique → fiche événement → lieu | Elle choisit une activité et s'y rend | E03, E08 |
| **UJ-3 — Trouver une association** | Un nouvel habitant | Entrée « Je suis nouvel habitant » | Profil → annuaire filtré → fiche association avec carte | Il contacte l'association | E05, E08 |
| **UJ-4 — Publier une actualité** | Un chargé de communication | Back-office | Rédaction avec composants et médias → relecture → publication programmée | L'actualité paraît à l'heure prévue, sans aide | E03, E09 |
| **UJ-5 — Basculer** | L'équipe projet | Site D11 validé en recette | Dernière migration delta → contrôle des URL → bascule DNS → suivi des 404 | Le nouveau site est en ligne, sans perte | E03–E07, E11 |

## Capabilities Matrix

| ID | Capability | Owning Epics | OKRs Moved |
|---|---|---|---|
| **CAP-1 — Socle et environnements** | Installer, déployer et mettre à jour le site de façon reproductible | E01 | OKR-2 |
| **CAP-2 — Pages et navigation** | Composer des pages et des rubriques, gérer les menus | E02, E10 | OKR-1, OKR-2 |
| **CAP-3 — Actualités et agenda** | Publier et lister actualités et événements | E03, E10 | OKR-1, OKR-2, OKR-5 |
| **CAP-4 — Démarches et formulaires** | Informer sur les démarches, recevoir des demandes | E04, E10 | OKR-1, OKR-2 |
| **CAP-5 — Annuaires** | Répertorier associations et commerces, avec carte | E05, E10 | OKR-1, OKR-2 |
| **CAP-6 — Publications et médias** | Kiosque, journal municipal, photothèque, médiathèque | E06, E10 | OKR-1, OKR-2 |
| **CAP-7 — Vie municipale** | Élus, conseil municipal, actes, tribunes, emploi, marchés | E07, E10 | OKR-1, OKR-2 |
| **CAP-8 — Trouvabilité** | Recherche, URL, redirections, sitemap, métadonnées | E08, E11 | OKR-1 |
| **CAP-9 — Contribution** | Rôles, workflow, publication programmée | E09 | OKR-5 |
| **CAP-10 — Expérience et accessibilité** | Design system, gabarits, RGAA, performance | E10, E11 | OKR-3, OKR-4, OKR-5 |
| **CAP-11 — Bascule** | Migration finale, mise en production, suivi | E11 | OKR-1, OKR-2 |

## Epic map

Les épics E02 à E07 sont des tranches verticales par domaine : chacun livre le modèle, la migration et la contribution de son domaine, vérifiables avec le thème par défaut avant le design. Les lots L0 à L9 de la roadmap restent les phases du planning.

### E01: Socle et environnements
- **Capacités :** CAP-1. **Pour :** l'équipe projet.
- Livre Drupal 11, DDEV, CI, modules du socle (S1.1 et S1.3 livrés), puis les environnements dev et staging chez l'hébergeur et le déploiement.
- **Vérifiable :** une PR fusionnée sur `staging` se déploie et passe `drush deploy` sans écart. **OKR :** OKR-2. **Dépend de :** accès à l'hébergeur.
- *Saved for this epic :* « l'hébergement reste chez l'hébergeur actuel ».

### E02: Pages et navigation
- **Capacités :** CAP-2. **Pour :** habitants, contributeurs.
- Livre le type Page avec ses composants, les rubriques (Pratique, Citoyenne, Animée, Attractive) et les menus, plus leur migration.
- **Vérifiable :** les pages et le menu principal migrés s'affichent avec leurs URL d'origine. **OKR :** OKR-1, OKR-2. **Dépend de :** E01, export D10.

### E03: Actualités et agenda *(premier épic proposé)*
- **Capacités :** CAP-3. **Pour :** habitants, chargés de communication.
- Livre les types Actualité et Événement (dates multiples, lieu), leurs listes filtrées et leur migration.
- **Vérifiable :** toutes les actualités et événements migrés sont listés et filtrables, et un contributeur en publie un. **OKR :** OKR-1, OKR-2, OKR-5. **Dépend de :** E01, médias (E06 partiel), export D10.

### E04: Démarches et formulaires
- **Capacités :** CAP-4. **Pour :** habitants.
- Livre le type Démarche (pièces, lieu, lien portail), les listes par thème et les formulaires (contact, signalement, subvention).
- **Vérifiable :** les démarches migrées sont classées, et un formulaire envoie une demande au bon service. **OKR :** OKR-1, OKR-2. **Dépend de :** E01, Lieu (E05).

### E05: Annuaires
- **Capacités :** CAP-5. **Pour :** habitants, associations, commerçants.
- Livre la fiche annuaire (association, commerce) géolocalisée, la recherche avec carte, le formulaire « figurer dans l'annuaire », et le type Lieu partagé.
- **Vérifiable :** l'annuaire migré se filtre par catégorie et s'affiche sur une carte. **OKR :** OKR-1, OKR-2. **Dépend de :** E01, export D10.

### E06: Publications et médias
- **Capacités :** CAP-6. **Pour :** habitants, journalistes.
- Livre la médiathèque migrée, le kiosque (journal municipal, programmes, liens Calameo) et la photothèque.
- **Vérifiable :** chaque publication du kiosque se télécharge à son ancienne adresse. **OKR :** OKR-1, OKR-2. **Dépend de :** E01, fichiers D10.

### E07: Vie municipale
- **Capacités :** CAP-7. **Pour :** habitants, journalistes.
- Livre élus, conseil municipal, actes administratifs, expressions politiques, offres d'emploi, grands projets, portraits.
- **Vérifiable :** les actes et tribunes migrés sont consultables par date. **OKR :** OKR-1, OKR-2. **Dépend de :** E01, E06.

### E08: Trouvabilité
- **Capacités :** CAP-8. **Pour :** habitants.
- Livre la recherche globale à facettes, la vérification des URL et redirections, le sitemap et les métadonnées par type.
- **Vérifiable :** le crawl de la liste des URL actuelles atteint la bande Good d'**URL préservées (OKR-1)** sur staging. **OKR :** OKR-1. **Dépend de :** E02 à E07.

### E09: Contribution
- **Capacités :** CAP-9. **Pour :** contributeurs.
- Livre les rôles, les permissions, le workflow de relecture, la publication programmée et le guide de contribution.
- **Vérifiable :** un rédacteur ne peut pas publier sans relecture. **OKR :** OKR-5. **Dépend de :** E02, E03.

### E10: Design system et gabarits *(phase 2, bloqué par le Figma)*
- **Capacités :** CAP-2 à CAP-7, CAP-10. **Pour :** tous.
- Livre les composants SDC issus du Figma, reliés aux composants de page, ainsi que les gabarits de chaque type et des listes.
- **Vérifiable :** chaque gabarit passe la bande Passable de **Conformité RGAA (OKR-3)**. **OKR :** OKR-3, OKR-4, OKR-5. **Dépend de :** Figma, E02 à E07.

### E11: Qualité et bascule
- **Capacités :** CAP-8, CAP-10, CAP-11. **Pour :** la Ville.
- Livre l'audit RGAA, l'audit de performance, la recette, la migration finale, la bascule DNS et le suivi des 404.
- **Vérifiable :** le site est en ligne, et OKR-1 est mesuré à J0 et J+7. **OKR :** OKR-1 à OKR-4. **Dépend de :** tous.

**Premier épic : E03 (Actualités et agenda).** C'est un volume important, avec un modèle simple et un fort usage. C'est le meilleur épic pilote pour valider toute la chaîne modèle → migration → contribution avant les domaines plus complexes (pages composées, annuaires). Son modèle peut démarrer sans l'export ; sa migration l'attend.

**Épic le plus incertain :** E02 (Pages et navigation). Les composants du site actuel (paragraphes) et leur correspondance avec le futur Figma ne sont pas encore connus.

## Deferred decisions and risks

| ID | Décision ou question | Qui tranche | Nécessaire avant |
|---|---|---|---|
| **OQ-1 — Bandes des OKRs** | Valider ou ajuster les cibles OKR-1 à OKR-5 | Ville (direction de la communication) | Fin du cadrage L0 |
| **OQ-2 — Accès au Drupal 10** | Obtenir l'export de la base, des fichiers et un accès admin | Ville / prestataire actuel | Début des migrations (E02–E07) |
| **OQ-3 — Capacités de l'hébergeur** | Versions PHP et MariaDB, Solr disponible ou non, environnements dev/staging, sauvegardes | Hébergeur actuel | E01 (environnements), E08 (recherche) |
| **OQ-4 — Échéance** | Date de mise en ligne visée | Ville | Arbitrage du périmètre |
| **OQ-5 — Contenus anciens** | Migrer, archiver ou supprimer les 134 contenus non modifiés depuis 2022 | Ville (communication) | E02–E07 |
| **OQ-6 — Sondages et PWA** | Reprendre ou abandonner ces fonctions du site actuel | Ville | E09 |
| **OQ-7 — Contributeurs** | Nombre de contributeurs, services, besoins de relecture | Ville | E09 |
| **OQ-8 — Données personnelles des annuaires** | Base légale et consentement pour les contacts publiés | Ville (DPO) | E05 |
| **OQ-9 — Liste des composants Figma** | Liste même provisoire des composants du design | Designer | Fin d'E02 |

**Risques**

| Risque | Effet | Ce qu'on fait |
|---|---|---|
| L'export D10 tarde | Les migrations sont bloquées | Modèle de contenu et inventaire public avancés sans l'export ; migrations testées sur un échantillon dès réception |
| Le Figma ne colle pas au modèle | Les composants sont à refaire | Demander la liste des composants tôt (OQ-9) ; contenu sans mise en page (INV-5) |
| L'hébergeur ne fournit pas les versions requises | Pas de déploiement Drupal 11 | Vérifier OQ-3 dès maintenant |
| URL perdues à la bascule | Perte de référencement, liens imprimés cassés | INV-1, crawl de contrôle (E08), suivi des 404 (E11) |
