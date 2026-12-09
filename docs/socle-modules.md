# Modules du socle (S1.3)

Modules contrib installés et préconfigurés pour servir de base au modèle de contenu (L2)
et à la migration (L3). Versions : voir `composer.lock`.

| Domaine | Module | Rôle | Configuration appliquée |
|---|---|---|---|
| Administration | **Gin** 5 | Thème d'administration | Thème admin du site, utilisé aussi pour l'édition de contenu (`node.settings:use_admin_theme`) |
| | **Gin Toolbar** 3 | Barre d'admin au style Gin sur le site public | — (la navigation admin est celle du module core *Navigation*) |
| URL / SEO | **Pathauto** (+ Token) | Alias d'URL automatiques | Motifs `contenu` = `/[node:title]`, `terme` = `/[term:vocabulary]/[term:name]` ; articles conservés (`ignore_words` vide), translittération active — voir [ADR 0002](adr/0002-strategie-url-a-plat.md) |
| | **Redirect** | Redirections 301 | Redirection automatique quand un alias change (`auto_redirect`), code 301 par défaut |
| | **Metatag** | Balises meta / partage | Valeurs par défaut du module (global, front, node, term, user, 403, 404) |
| | **Simple XML Sitemap** | `/sitemap.xml` | Sitemap `default` créé ; types de contenu à inclure en L2 |
| Contribution | **Paragraphs** (+ ERR) | Composants de contenu | Aucun type de paragraphe pour l'instant (L2) |
| | **Linkit** | Recherche de contenus internes dans le bouton « lien » de CKEditor 5 | Activé sur `basic_html` et `full_html` avec le profil `default` ; filtre « Linkit URL converter » placé avant le filtrage HTML ; attributs `data-entity-*` autorisés dans `basic_html` |
| | **Field Group** | Onglets / groupes dans les formulaires | — (L2 / L5) |
| | **Scheduler** | Publication / dépublication programmée | À activer par type de contenu (L2) |
| | **Content Moderation** (+ Workflows) | Brouillon → publié → archivé | Workflow `editorial` installé, pas encore rattaché à un type de contenu (L2, affiné en S5.2) |
| Médias | **Media**, **Media Library** | Médiathèque | Types : image, document, audio, vidéo, vidéo distante |
| | **Focal Point** (+ Crop) | Point focal pour les recadrages | Widget point focal sur les images (formulaire complet + médiathèque) ; styles d'image associés en phase 2 (design) |
| Migration | **Migrate**, **Migrate Plus**, **Migrate Tools** | Reprise de contenu depuis le D10 | Commandes `drush migrate:*` disponibles (L3) |

## Reste à faire dans les lots suivants

- **L2** : rattacher Pathauto (motifs spécifiques si besoin), Scheduler, Content Moderation, Metatag et le sitemap à chaque type de contenu.
- **L3** : module `redirect_404` à envisager pour suivre les 404 après la bascule.
- **S5.1** : permissions des rôles (Linkit, médiathèque, transitions du workflow, Scheduler).
- **Phase 2** : styles d'image avec recadrage *focal point* selon les gabarits Figma.

## Vérifier localement

```bash
ddev drush pm:list --status=enabled --no-core
ddev drush simple-sitemap:generate   # génère /sitemap.xml
```
