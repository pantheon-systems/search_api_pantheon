<?php

namespace Drupal\search_api_pantheon\Cli;

use Drupal\Core\Command\DrupalConsoleLogger;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Logger\ConsoleLogger;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Builds a stderr console logger for the dr commands.
 */
trait ConsoleLoggerTrait {

  /**
   * Returns a logger that writes to the console error output.
   *
   * @SuppressWarnings(PHPMD.StaticAccess)
   */
  protected function consoleLogger(OutputInterface $output): LoggerInterface {
    $errorOutput = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
    return new ConsoleLogger($errorOutput, DrupalConsoleLogger::verbosityLevelMap());
  }

}
