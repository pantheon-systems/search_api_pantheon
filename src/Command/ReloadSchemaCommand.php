<?php

namespace Drupal\search_api_pantheon\Command;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\search_api_pantheon\Cli\ConsoleLoggerTrait;
use Drupal\search_api_pantheon\GetPantheonSolrServerTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Reloads the latest schema on the Solr server.
 */
#[AsCommand(
  name: self::NAME,
  description: 'Reload the latest schema.',
  usages: ['search-api-pantheon:reloadSchema'],
)]
final class ReloadSchemaCommand {

  use GetPantheonSolrServerTrait;
  use ConsoleLoggerTrait;

  public const NAME = 'search-api-pantheon:reloadSchema';

  public function __construct(EntityTypeManagerInterface $entityTypeManager) {
    $this->storage = $entityTypeManager->getStorage('search_api_server');
  }

  public function __invoke(OutputInterface $output): int {
    try {
      $this->getPantheonSolrConnector()->reloadCore();
    }
    catch (\Exception $e) {
      $this->consoleLogger($output)->error((string) $e);
    }
    return Command::SUCCESS;
  }

}
