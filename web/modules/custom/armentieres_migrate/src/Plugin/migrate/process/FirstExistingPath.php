<?php

declare(strict_types=1);

namespace Drupal\armentieres_migrate\Plugin\migrate\process;

use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\migrate\Attribute\MigrateProcess;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;
use Drupal\path_alias\AliasManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Premier lien utilisable parmi des candidats, pour un champ Lien.
 *
 * Chaque candidat est une URL externe (https://…) ou un chemin interne
 * (/carte-didentite). Une URL externe est retenue telle quelle ; un chemin
 * interne n'est retenu que si une page existe à cette adresse. Sans
 * candidat utilisable, le lien devient « route:<nolink> » (entrée sans lien)
 * plutôt qu'un lien mort.
 *
 * @code
 * link/uri:
 *   plugin: armentieres_first_existing_path
 *   source: candidates
 * @endcode
 */
#[MigrateProcess('armentieres_first_existing_path', handle_multiples: TRUE)]
final class FirstExistingPath extends ProcessPluginBase implements ContainerFactoryPluginInterface {

  /**
   * {@inheritdoc}
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected readonly AliasManagerInterface $aliasManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('path_alias.manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property): string {
    foreach ((array) $value as $candidate) {
      $candidate = trim((string) $candidate);
      if (preg_match('#^https?://#i', $candidate)) {
        return $candidate;
      }
      if (str_starts_with($candidate, '/') && $this->aliasManager->getPathByAlias($candidate) !== $candidate) {
        return 'internal:' . $candidate;
      }
    }
    return 'route:<nolink>';
  }

}
