/**
 * @file
 * Taille du texte et réglages d'affichage, mémorisés d'une visite à l'autre
 * (d'après le script de la maquette). L'état initial est appliqué avant le
 * rendu par js/preferences-init.js ; ce script synchronise les boutons.
 */
((Drupal, once) => {
  const root = document.documentElement;

  const memoriser = (cle, valeur) => {
    try {
      window.localStorage.setItem(cle, valeur);
    }
    catch (e) {
      // Stockage indisponible : le réglage vaut pour la page en cours.
    }
  };

  const taille = (valeur) => {
    root.style.fontSize = valeur === '100' ? '' : `${valeur}%`;
    root.classList.toggle('grand', valeur !== '100');
    document.querySelectorAll('.taille button, .taille-menu button').forEach((b) => {
      b.setAttribute('aria-pressed', String(b.dataset.t === valeur));
    });
    memoriser('arm-taille', valeur);
  };

  const appliquer = (cle, actif) => {
    root.classList.toggle(cle, actif);
    document.querySelectorAll(`.reglage[data-classe="${cle}"]`).forEach((r) => {
      r.setAttribute('aria-checked', String(actif));
    });
    memoriser(`arm-${cle}`, actif ? '1' : '');
  };

  Drupal.behaviors.armentieresAccessibilite = {
    attach(context) {
      once('armentieres-taille', '.taille button, .taille-menu button', context).forEach((bouton) => {
        bouton.addEventListener('click', () => taille(bouton.dataset.t));
      });

      once('armentieres-reglage', '.reglage', context).forEach((reglage) => {
        // État affiché = état appliqué au chargement.
        reglage.setAttribute('aria-checked', String(root.classList.contains(reglage.dataset.classe)));
        reglage.addEventListener('click', () => {
          appliquer(reglage.dataset.classe, reglage.getAttribute('aria-checked') !== 'true');
        });
      });

      once('armentieres-reinit', '.reinit', context).forEach((bouton) => {
        bouton.addEventListener('click', () => {
          document.querySelectorAll('.reglage').forEach((r) => appliquer(r.dataset.classe, false));
          taille('100');
        });
      });

      // Boutons de taille : refléter la taille mémorisée.
      once('armentieres-taille-etat', 'html', context).forEach(() => {
        const actuelle = root.style.fontSize ? root.style.fontSize.replace('%', '') : '100';
        document.querySelectorAll('.taille button, .taille-menu button').forEach((b) => {
          b.setAttribute('aria-pressed', String(b.dataset.t === actuelle));
        });
      });
    },
  };
})(Drupal, once);
