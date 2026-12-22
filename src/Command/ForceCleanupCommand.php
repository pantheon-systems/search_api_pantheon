<?php

namespace Drupal\search_api_pantheon\Command;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\search_api_pantheon\Cli\QueryTrait;
use Drupal\search_api_pantheon\GetPantheonSolrServerTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

/**
 * Force Solr server cleanup if hash has changed.
 */
#[AsCommand(
  name: self::NAME,
  description: 'Force Solr server cleanup if hash has changed.',
  aliases: ['sapfc'],
  usages: ['search-api-pantheon:force-cleanup'],
)]
final class ForceCleanupCommand {

  use GetPantheonSolrServerTrait;
  use QueryTrait;

  public const NAME = 'search-api-pantheon:force-cleanup';

  public function __construct(EntityTypeManagerInterface $entityTypeManager) {
    $this->storage = $entityTypeManager->getStorage('search_api_server');
  }

  public function __invoke(): int {
    return $this->runForceClean() === 0 ? Command::SUCCESS : Command::FAILURE;
  }

}
