<?php

declare(strict_types=1);

namespace Drupal\armentieres_core\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Aide en ligne du module.
 */
final class HelpHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name === 'help.page.armentieres_core') {
      return '<p>' . $this->t("Fonctionnalités transverses du site de la Ville d'Armentières.") . '</p>';
    }
    return NULL;
  }

}
