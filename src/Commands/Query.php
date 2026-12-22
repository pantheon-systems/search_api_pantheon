<?php

namespace Drupal\search_api_pantheon\Commands;

use Drupal\search_api_pantheon\Cli\QueryTrait;

/**
 * A Drush command file.
 */
class Query extends PantheonCommandBase {

  use QueryTrait;

  /**
   * Search_api_pantheon:select.
   *
   * @usage search-api-pantheon:select <query>
   *   Runs a select query against Pantheon Solr.
   *
   * @command search-api-pantheon:select
   *
   * @option wt Output format
   * @option rows Number of rows to return
   * @option qf Query fields
   * @option defType Default search type
   * @option omitHeader Do not output header
   * @option fields Fields to return
   *
   * @aliases saps
   */
  public function select(
    $query,
    $options = [
      'wt' => 'json',
      'rows' => 10,
      'qf' => '',
      'defType' => 'edismax',
      'omitHeader' => 'true',
      'fields' => 'ss_search_api_id,ss_search_api_language,score,hash',
    ],
  ) {
    return $this->runSelect($query, $options, $this->logger(), $this->output());
  }

  /**
   * Force Solr server cleanup if hash has changed.
   *
   * @usage search-api-pantheon:force-cleanup
   *   Force server cleanup by updating hash and running a delete query.
   *
   * @command search-api-pantheon:force-cleanup
   *
   * @aliases sapfc
   *
   * @throws \Drupal\search_api_solr\SearchApiSolrException
   * @throws \Exception
   */
  public function forceServerClean() {
    return $this->runForceClean();
  }

}
