<?php

namespace Drupal\search_api_pantheon\Command;

use Drupal\search_api_pantheon\Cli\ConsoleLoggerTrait;
use Drupal\search_api_pantheon\Services\SchemaPoster;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Views a schema file from the Solr server.
 */
#[AsCommand(
  name: self::NAME,
  description: 'View a Schema File.',
  aliases: ['sapvs'],
  usages: ['sapvs schema.xml', 'search-api-pantheon:view-schema elevate.xml'],
)]
final class ViewSchemaCommand {

  use ConsoleLoggerTrait;

  public const NAME = 'search-api-pantheon:view-schema';

  public function __construct(
    #[Autowire(service: 'search_api_pantheon.schema_poster')]
    private readonly SchemaPoster $schemaPoster,
  ) {}

  public function __invoke(
    OutputInterface $output,
    #[Argument('Filename to retrieve.')]
    string $filename = 'schema.xml',
  ): int {
    $this->consoleLogger($output)->notice($this->schemaPoster->viewSchema($filename));
    return Command::SUCCESS;
  }

}
