<?php

namespace Drupal\search_api_pantheon\Command;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\search_api_pantheon\Cli\TestIndexAndQueryTrait;
use Drupal\search_api_pantheon\GetPantheonSolrServerTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

/**
 * Pings the Solr host.
 */
#[AsCommand(
  name: self::NAME,
  description: 'Ping the solr server.',
  aliases: ['sapp'],
  usages: ['search-api-pantheon:ping'],
)]
final class PingCommand {

  use GetPantheonSolrServerTrait;
  use TestIndexAndQueryTrait;

  public const NAME = 'search-api-pantheon:ping';

  public function __construct(EntityTypeManagerInterface $entityTypeManager) {
    $this->storage = $entityTypeManager->getStorage('search_api_server');
  }

  public function __invoke(): int {
    return $this->pingSolr() === 0 ? Command::SUCCESS : Command::FAILURE;
  }

}
