<?php

/**
 * @file
 * Extrait les photos de la maquette d'Ophélie vers les fichiers publics.
 *
 * Les photos sont intégrées (base64) dans la maquette de la branche
 * « Webdesign ». Elles ne sont pas versionnées dans le thème : ce script les
 * extrait localement dans web/sites/default/files/maquette/, dossier ignoré
 * par git, où le thème les cherche (voir data/accueil.yml).
 *
 * Usage : php scripts/maquette-photos.php <maquette.html> <dossier-cible>
 * Normalement lancé via « ddev maquette-photos ».
 */

declare(strict_types=1);

[$script, $source, $target] = $argv + [NULL, NULL, NULL];
if ($source === NULL || $target === NULL || !is_file($source)) {
  fwrite(STDERR, "Usage : php $script <maquette.html> <dossier-cible>\n");
  exit(1);
}

// Ordre d'apparition dans la maquette : fond du bandeau (CSS), puis images
// du corps de page.
$names = array_merge(
  ['accueil-bandeau'],
  array_map(static fn(int $i): string => "actu-$i", range(1, 5)),
  ['agenda-1'],
  array_map(static fn(int $i): string => "commerce-$i", range(1, 2)),
  array_map(static fn(int $i): string => "album-$i", range(1, 6)),
  array_map(static fn(int $i): string => "publication-$i", range(1, 2)),
);
$extensions = ['jpeg' => 'jpg', 'jpg' => 'jpg', 'png' => 'png', 'webp' => 'webp', 'svg+xml' => 'svg'];

$html = (string) file_get_contents($source);
preg_match_all('#data:image/([a-z+]+);base64,([A-Za-z0-9+/=]+)#', $html, $matches, PREG_SET_ORDER);
if (count($matches) !== count($names)) {
  fwrite(STDERR, sprintf("Attention : %d images trouvées, %d attendues. La maquette a peut-être changé.\n", count($matches), count($names)));
}

if (!is_dir($target) && !mkdir($target, 0775, TRUE)) {
  fwrite(STDERR, "Impossible de créer $target\n");
  exit(1);
}
$written = 0;
foreach ($names as $index => $name) {
  if (!isset($matches[$index])) {
    break;
  }
  [, $mime, $data] = $matches[$index];
  $file = $target . '/' . $name . '.' . ($extensions[$mime] ?? $mime);
  file_put_contents($file, base64_decode($data));
  $written++;
}
echo "$written photos extraites dans $target\n";
