<?php

namespace Drupal\search_api_pantheon\Command;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\search_api_pantheon\Cli\ConsoleLoggerTrait;
use Drupal\search_api_pantheon\Cli\QueryTrait;
use Drupal\search_api_pantheon\GetPantheonSolrServerTrait;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Runs a select query against Pantheon Solr.
 */
#[AsCommand(
  name: self::NAME,
  description: 'Runs a select query against Pantheon Solr.',
  aliases: ['saps'],
  usages: ['search-api-pantheon:select <query>'],
)]
final class SelectCommand {

  use GetPantheonSolrServerTrait;
  use QueryTrait;
  use ConsoleLoggerTrait;

  public const NAME = 'search-api-pantheon:select';

  public function __construct(EntityTypeManagerInterface $entityTypeManager) {
    $this->storage = $entityTypeManager->getStorage('search_api_server');
  }

  public function __invoke(
    OutputInterface $output,
    #[Argument('The query to run')]
    string $query,
    #[Option(description: 'Output format', name: 'wt')]
    string $writerType = 'json',
    #[Option(description: 'Number of rows to return', name: 'rows')]
    int $rows = 10,
    #[Option(description: 'Query fields', name: 'qf')]
    string $queryFields = '',
    #[Option(description: 'Default search type', name: 'defType')]
    string $defType = 'edismax',
    #[Option(description: 'Do not output header', name: 'omitHeader')]
    string $omitHeader = 'true',
    #[Option(description: 'Fields to return', name: 'fields')]
    string $fields = 'ss_search_api_id,ss_search_api_language,score,hash',
  ): int {
    $options = [
      'wt' => $writerType,
      'rows' => $rows,
      'qf' => $queryFields,
      'defType' => $defType,
      'omitHeader' => $omitHeader,
      'fields' => $fields,
    ];
    return $this->runSelect($query, $options, $this->consoleLogger($output), $output) === 0 ? Command::SUCCESS : Command::FAILURE;
  }

}
