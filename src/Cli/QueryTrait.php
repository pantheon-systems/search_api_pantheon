<?php

namespace Drupal\search_api_pantheon\Cli;

use Drupal\search_api_solr\SearchApiSolrException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Shared select and cleanup logic for the Drush and dr commands.
 *
 * Classes using this trait must also use GetPantheonSolrServerTrait.
 */
trait QueryTrait {

  /**
   * Runs a select query against Pantheon Solr.
   *
   * @param string $query
   *   The query string.
   * @param array $options
   *   Keys: wt, rows, qf, defType, omitHeader, fields.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The output.
   *
   * @return int
   *   0 on success, 1 on failure.
   */
  protected function runSelect(string $query, array $options, LoggerInterface $logger, OutputInterface $output): int {
    $logger->notice('Running a select query against Pantheon Solr.');

    $logger->notice('Query: ' . urldecode($query));
    $options['query'] = urldecode($query);

    $connector = $this->getPantheonSolrConnector();
    $query_object = $connector->getSelectQuery();
    $query_object->setOptions($options);
    $query_object->setResponseWriter($options['wt']);

    if ($options['defType']) {
      $query_object->addParam('defType', $options['defType']);
    }
    if ($options['omitHeader']) {
      $query_object->setOmitHeader(TRUE);
    }
    if ($options['qf']) {
      $query_object->addParam('qf', $options['qf']);
    }

    $query_object->addParam('TZ', 'UTC');

    try {
      $result = $connector->execute($query_object);
      $logger->notice('Query executed successfully.');
      $logger->notice('Query result:');
      $output->writeln(json_encode($result->getData(), \JSON_PRETTY_PRINT));
      return 0;
    }
    catch (SearchApiSolrException $e) {
      $logger->error('Query failed with message:');
      $output->writeln(json_encode(['error' => $e->getMessage()], \JSON_PRETTY_PRINT));
      return 1;
    }
  }

  /**
   * Force Solr server cleanup if hash has changed.
   *
   * @return int
   *   0 on success.
   *
   * @throws \Drupal\search_api_solr\SearchApiSolrException
   * @throws \Exception
   */
  protected function runForceClean(): int {
    $server = $this->getPantheonSolrServer();
    $connector = $this->getPantheonSolrConnector();
    $properties['status'] = TRUE;
    $properties['read_only'] = FALSE;
    foreach ($server->getIndexes($properties) as $index) {
      // We are sure this server is only available to this env so it is safe
      // to delete all of the server contents.
      $query = '*:*';

      $update_query = $connector->getUpdateQuery();
      $update_query->addDeleteQuery($query);
      $connector->update($update_query, $server->getBackend()->getCollectionEndpoint($index));
      \Drupal::state()->set('search_api_solr.' . $index->id() . '.last_update', \Drupal::time()->getCurrentTime());
    }
    return 0;
  }

}
