/**
 * @file
 * Filtres de l'agenda : un seul filtre actif à la fois (démonstration
 * visuelle, comme dans la maquette, en attendant le type Événement).
 */
((Drupal, once) => {
  Drupal.behaviors.armentieresAgendaFiltres = {
    attach(context) {
      once('armentieres-agenda-filtres', '.filtres', context).forEach((groupe) => {
        const boutons = [...groupe.querySelectorAll('button')];
        boutons.forEach((bouton) => {
          bouton.addEventListener('click', () => {
            boutons.forEach((b) => b.setAttribute('aria-pressed', String(b === bouton)));
          });
        });
      });
    },
  };
})(Drupal, once);
