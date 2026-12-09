<?php

declare(strict_types=1);

namespace Drupal\armentieres_migrate\Plugin\migrate\process;

use Drupal\migrate\Attribute\MigrateProcess;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * Lien d'une entrée de menu : le contenu migré, sinon une entrée sans lien.
 *
 * Une rubrique pas encore reprise (page absente du lot scrapé) devient une
 * entrée « <nolink> » : l'arborescence du menu est conservée, et l'entrée
 * pointera vers la page dès qu'elle sera importée (migrate:import --update).
 *
 * @code
 * link/uri:
 *   plugin: armentieres_menu_link_uri
 *   source: '@_nid'
 * @endcode
 */
#[MigrateProcess('armentieres_menu_link_uri')]
final class MenuLinkUri extends ProcessPluginBase {

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property): string {
    if (is_array($value)) {
      $value = reset($value);
    }
    return is_numeric($value) ? 'entity:node/' . $value : 'route:<nolink>';
  }

}
