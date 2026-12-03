<?php

namespace Drupal\search_api_pantheon\Commands;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\search_api_pantheon\Cli\DiagnoseTrait;

/**
 * A Drush command file.
 *
 * In addition to this file, you need a drush.services.yml
 * in root of your module, and a composer.json file that provides the name
 * of the services file to use.
 *
 * See these files for an example of injecting Drupal services:
 *   - http://cgit.drupalcode.org/devel/tree/src/Commands/DevelCommands.php
 *   - http://cgit.drupalcode.org/devel/tree/drush.services.yml
 */
class Diagnose extends PantheonCommandBase {

  use DiagnoseTrait;

  public function __construct(EntityTypeManagerInterface $entityTypeManager, protected string $drupalRoot) {
    parent::__construct($entityTypeManager);
  }

  /**
   * Search_api_pantheon:diagnose.
   *
   * @usage search-api-pantheon:diagnose
   *   Connect to the pantheon search server.
   *
   * @command search-api-pantheon:diagnose
   * @aliases sapd
   */
  public function solrDiagnose(): int {
    return $this->runDiagnose($this->drupalRoot, $this->logger());
  }

}
