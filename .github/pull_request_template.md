## Story

Closes #

## Ce qui change

-

## Comment tester

```bash
git switch <branche> && ddev composer install && ddev drush deploy
```

1.

## Checklist

- [ ] La PR cible la bonne branche (`dev` pour une feature, `main` pour un hotfix)
- [ ] Config exportée et committée (`ddev drush cex -y`) — uniquement mes changements
- [ ] `ddev composer lint` passe
- [ ] Pas de secret, de dump SQL ni de fichier de `files/`
- [ ] Documentation mise à jour si nécessaire (README, docs/)
