<?php

namespace Drupal\search_api_pantheon\Command;

use Drupal\Core\Config\ConfigInstallerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\File\FileSystemInterface;
use Drupal\search_api_pantheon\Cli\ConsoleLoggerTrait;
use Drupal\search_api_pantheon\Cli\TestIndexAndQueryTrait;
use Drupal\search_api_pantheon\GetPantheonSolrServerTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Indexes a single item and immediately queries it.
 */
#[AsCommand(
  name: self::NAME,
  description: 'Connect to the pantheon search server to index a single item and immediately query it.',
  aliases: ['sap-tiq'],
  usages: ['search-api-pantheon:test-index-and-query'],
)]
final class TestIndexAndQueryCommand {

  use GetPantheonSolrServerTrait;
  use TestIndexAndQueryTrait;
  use ConsoleLoggerTrait;

  public const NAME = 'search-api-pantheon:test-index-and-query';

  public function __construct(
    EntityTypeManagerInterface $entityTypeManager,
    #[Autowire(service: 'extension.list.module')]
    private readonly ModuleExtensionList $moduleExtensionList,
    #[Autowire(service: 'file_system')]
    private readonly FileSystemInterface $fileSystem,
    #[Autowire(service: 'config.installer')]
    private readonly ConfigInstallerInterface $configInstaller,
  ) {
    $this->storage = $entityTypeManager->getStorage('search_api_server');
  }

  public function __invoke(OutputInterface $output): int {
    $status = $this->runTestIndexAndQuery($this->consoleLogger($output), $this->moduleExtensionList, $this->fileSystem, $this->configInstaller);
    return $status === 0 ? Command::SUCCESS : Command::FAILURE;
  }

}
