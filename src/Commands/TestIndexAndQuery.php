<?php

namespace Drupal\search_api_pantheon\Commands;

use Drupal\Core\Config\ConfigInstallerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\search_api_pantheon\Cli\TestIndexAndQueryTrait;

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
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class TestIndexAndQuery extends PantheonCommandBase {

  use TestIndexAndQueryTrait;

  /**
   * Class Constructor.
   */
  public function __construct(
    EntityTypeManagerInterface $entityTypeManager,
    protected FileSystemInterface $fileSystem,
    protected ConfigInstallerInterface $configInstaller,
  ) {
    parent::__construct($entityTypeManager);
  }

  /**
   * Search_api_pantheon:test-index-and-query.
   *
   * @usage search-api-pantheon:test-index-and-query
   *   Connect to the pantheon search server to index a single item and immediately query it.
   *
   * @command search-api-pantheon:test-index-and-query
   * @aliases sap-tiq
   *
   * @SuppressWarnings(PHPMD.StaticAccess)
   */
  public function testIndexAndQuery(): int {
    return $this->runTestIndexAndQuery(
      $this->logger(),
      \Drupal::service('extension.list.module'),
      $this->fileSystem,
      $this->configInstaller,
    );
  }

  /**
   * Pings the Solr host.
   *
   * @usage search-api-pantheon:ping
   *   Ping the solr server.
   *
   * @command search-api-pantheon:ping
   * @aliases sapp
   *
   * @return int
   *   0 on success, 1 on failure.
   */
  public function pingSolrHost(): int {
    return $this->pingSolr();
  }

}
