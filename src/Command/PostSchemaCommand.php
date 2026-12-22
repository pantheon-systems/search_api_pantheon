<?php

namespace Drupal\search_api_pantheon\Command;

use Drupal\search_api_pantheon\Cli\ConsoleLoggerTrait;
use Drupal\search_api_pantheon\Services\SchemaPoster;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Finder\Finder;

/**
 * Posts the latest schema to the Solr server.
 */
#[AsCommand(
  name: self::NAME,
  description: 'Post the latest schema to the Solr server.',
  aliases: ['sapps'],
  usages: ['search-api-pantheon:postSchema [path]'],
)]
final class PostSchemaCommand {

  use ConsoleLoggerTrait;

  public const NAME = 'search-api-pantheon:postSchema';

  public function __construct(
    #[Autowire(service: 'search_api_pantheon.schema_poster')]
    private readonly SchemaPoster $schemaPoster,
  ) {}

  public function __invoke(
    OutputInterface $output,
    #[Argument('Path to schema files (Leave empty to use default schema).')]
    string $path = '',
  ): int {
    $logger = $this->consoleLogger($output);
    try {
      $files = [];
      if ($path) {
        if (!is_dir($path)) {
          throw new \Exception("Path '$path' is not a directory.");
        }
        $finder = new Finder();
        // Only work with direct children.
        $finder->depth('== 0');
        $finder->files()->in($path);
        if (!$finder->hasResults()) {
          throw new \Exception("Path '$path' does not contain any files.");
        }
        foreach ($finder as $file) {
          $files[$file->getfilename()] = $file->getContents();
        }
      }

      $result = $this->schemaPoster->postSchema(files: $files);
      $logger->{$result[0]}($result[1]);
      if ($result[0] === 'info') {
        return Command::SUCCESS;
      }
    }
    catch (\Exception $e) {
      $logger->error((string) $e);
    }
    return Command::FAILURE;
  }

}
