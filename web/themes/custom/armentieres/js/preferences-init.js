/**
 * @file
 * Applique les préférences d'affichage mémorisées avant le premier rendu.
 *
 * Chargé dans le <head> sans dépendance : il ne fait que poser des classes
 * sur <html>. Les boutons qui modifient ces préférences sont dans le
 * composant accessibility-panel.
 */
((root) => {
  try {
    const size = window.localStorage.getItem('arm-taille');
    if (size && size !== '100') {
      root.style.fontSize = `${size}%`;
      root.classList.add('grand');
    }
    ['contraste', 'lisible', 'espace', 'souligne', 'calme'].forEach((key) => {
      if (window.localStorage.getItem(`arm-${key}`)) {
        root.classList.add(key);
      }
    });
  } catch (e) {
    // Stockage indisponible (navigation privée) : affichage par défaut.
  }
})(document.documentElement);
