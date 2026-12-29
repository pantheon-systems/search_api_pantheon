<?php

namespace Drupal\search_api_pantheon\Command;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\search_api_pantheon\Cli\ConsoleLoggerTrait;
use Drupal\search_api_pantheon\Cli\DiagnoseTrait;
use Drupal\search_api_pantheon\GetPantheonSolrServerTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Connects to the Pantheon search server and reports its configuration.
 */
#[AsCommand(
  name: self::NAME,
  description: 'Connect to the pantheon search server.',
  aliases: ['sapd'],
  usages: ['search-api-pantheon:diagnose'],
)]
final class DiagnoseCommand {

  use GetPantheonSolrServerTrait;
  use DiagnoseTrait;
  use ConsoleLoggerTrait;

  public const NAME = 'search-api-pantheon:diagnose';

  public function __construct(
    EntityTypeManagerInterface $entityTypeManager,
    #[Autowire(param: 'app.root')]
    private readonly string $drupalRoot,
  ) {
    $this->storage = $entityTypeManager->getStorage('search_api_server');
  }

  public function __invoke(OutputInterface $output): int {
    return $this->runDiagnose($this->drupalRoot, $this->consoleLogger($output)) === 0 ? Command::SUCCESS : Command::FAILURE;
  }

}
