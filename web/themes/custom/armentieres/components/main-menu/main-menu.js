/**
 * @file
 * Menu principal : un seul sous-menu ouvert à la fois, fermeture par Échap
 * ou clic extérieur, menu mobile (d'après le script de la maquette).
 */
((Drupal, once) => {
  Drupal.behaviors.armentieresMainMenu = {
    attach(context) {
      once('armentieres-main-menu', 'nav.principal', context).forEach((nav) => {
        const onglets = [...nav.querySelectorAll('button.onglet')];
        const fermerTout = () => onglets.forEach((b) => b.setAttribute('aria-expanded', 'false'));

        onglets.forEach((bouton) => {
          bouton.addEventListener('click', (event) => {
            const ouvert = bouton.getAttribute('aria-expanded') === 'true';
            fermerTout();
            bouton.setAttribute('aria-expanded', String(!ouvert));
            event.stopPropagation();
          });
        });

        document.addEventListener('click', (event) => {
          if (!event.target.closest('.sous-menu')) {
            fermerTout();
          }
        });

        document.addEventListener('keydown', (event) => {
          if (event.key === 'Escape') {
            const ouvert = onglets.find((b) => b.getAttribute('aria-expanded') === 'true');
            fermerTout();
            if (ouvert) {
              ouvert.focus();
            }
          }
        });

        const burger = document.getElementById('burger');
        if (burger) {
          burger.addEventListener('click', (event) => {
            const ouvert = nav.classList.toggle('ouvert');
            burger.setAttribute('aria-expanded', String(ouvert));
            burger.setAttribute('aria-label', ouvert ? 'Fermer le menu' : 'Ouvrir le menu');
            event.stopPropagation();
          });
        }
      });
    },
  };
})(Drupal, once);
