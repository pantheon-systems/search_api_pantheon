<?php

namespace Drupal\search_api_pantheon\Cli;

use Drupal\Core\Config\ConfigInstallerInterface;
use Drupal\Core\Config\FileStorage;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\File\FileSystemInterface;
use Drupal\search_api\Entity\Index;
use Psr\Log\LoggerInterface;
use Solarium\Core\Query\Result\ResultInterface;
use Solarium\QueryType\Update\Query\Document as UpdateDocument;
use Symfony\Component\Yaml\Yaml;

/**
 * Shared index-and-query test logic for the Drush and dr commands.
 *
 * Classes using this trait must also use GetPantheonSolrServerTrait.
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
trait TestIndexAndQueryTrait {

  /**
   * Indexes a single item into a temporary index and queries it.
   *
   * @return int
   *   0 on success, 1 on failure.
   */
  protected function runTestIndexAndQuery(
    LoggerInterface $logger,
    ModuleExtensionList $moduleExtensionList,
    FileSystemInterface $fileSystem,
    ConfigInstallerInterface $configInstaller,
  ): int {
    $index = NULL;
    try {
      $response = $this->pingSolr();
      $logger->notice('Ping Received Response? {var}', [
        'var' => $response === 0 ? '✅' : '❌',
      ]);
      // Create a new random index.
      $logger->notice("Creating temporary index...");
      $module_root = $moduleExtensionList->getPath('search_api_pantheon');
      $value = Yaml::parseFile($module_root . '/.ci/config/search_api.index.solr_index.yml');

      // Update index from config.
      if (isset($value['datasource_settings']["entity:node"])) {
        unset($value['datasource_settings']["entity:node"]);
      }
      $value['datasource_settings']['solr_document'] = [
        'id_field' => 'id',
        'request_handler' => '',
        'default_query' => '*:*',
        'label_field' => '',
        'language_field' => '',
        'url_field' => '',
      ];
      $index_id = $value['id'] . '_' . uniqid();
      $value['id'] = $index_id;
      $value['server'] = $this->getPantheonSolrServer()->id();
      $value['dependencies']['config'] = [
        'search_api.server.' . $value['server'],
      ];
      $logger->notice("Creating temporary index using server: " . $value['server']);
      $directory = 'temporary://' . $index_id;
      $fileSystem->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
      $yaml = Yaml::dump($value);
      file_put_contents($directory . '/search_api.index.' . $index_id . '.yml', $yaml);
      $config_source = new FileStorage($directory);
      $configInstaller->installOptionalConfig($config_source);
      $index = Index::load($index_id);
      $index->save();
      $logger->notice("Temporary index created.");

      $indexSingleItemQuery = $this->indexSingleItem($index->id());
      $logger->notice('Solr Update index with one document Response: {code} {reason}', [
        'code' => $indexSingleItemQuery->getResponse()->getStatusCode(),
        'reason' => $indexSingleItemQuery->getResponse()->getStatusMessage(),
      ]);

      if ($indexSingleItemQuery->getResponse()->getStatusCode() !== 200) {
        throw new \Exception('Cannot unable to index simple item. Have you created an index for the server?');
      }

      $logger->notice("Querying Solr for the indexed item...");
      $data = $this->getPantheonSolrConnector()->getLuke();
      $numDocs = $data['index']['numDocs'] ?? -1;
      if ($numDocs === 1) {
        $logger->notice('We got exactly 1 result ✅');
      }
      else {
        $logger->notice('We did not get exactly 1 result ❌ (numDocs = {numDocs})', [
          'numDocs' => $numDocs,
        ]);
      }
    }
    catch (\Exception $e) {
      $logger->emergency('An exception occurred: {message}', [
        'message' => $e->getMessage(),
        'exception' => $e,
      ]);
      return 1;
    }
    catch (\Throwable $t) {
      $logger->emergency('An error occurred: {message}', [
        'message' => $t->getMessage(),
        'exception' => $t,
      ]);
      return 1;
    }
    finally {
      if ($index) {
        $logger->notice('Removing content and index {index_id}', [
          'index_id' => $index->id(),
        ]);

        $this->deleteSingleItem('1-' . $index->id());
        $index->delete();
      }
    }
    $logger->notice(
      "If there's an issue with Solr, it would have shown up here. You should be good to go!"
    );
    return 0;
  }

  /**
   * Pings the Solr host.
   *
   * @return int
   *   0 on success, 1 on failure.
   */
  protected function pingSolr(): int {
    try {
      if ((int) ($this->getPantheonSolrConnector()->pingServer()['responseHeader']['status'] ?? -1) === 0) {
        return 0;
      }
    }
    catch (\Exception $e) {
    }
    catch (\Throwable $t) {
    }
    return 1;
  }

  /**
   * Indexes a single item.
   *
   * @param string $index_id
   *   ID of index to add this item to.
   *
   * @return \Solarium\Core\Query\Result\ResultInterface|\Solarium\QueryType\Update\Result
   *   The result.
   */
  protected function indexSingleItem(string $index_id) {
    // Create a new document.
    $document = new UpdateDocument();

    // Set a field value as property.
    $document->id = "1-" . $index_id;

    $document->index_id = $index_id;

    // Set a field value as array entry.
    $document['population'] = 120000;

    // Set a field value with the setField method, including a boost.
    $document->setField('name', 'example doc', 3);

    // Add two values to a multivalue field.
    $document->addField('countries', 'NL');
    $document->addField('countries', 'UK');
    $document->addField('countries', 'US');

    // example: add / remove field with methods.
    $document->setField('dummy', 10);
    $document->removeField('dummy');

    // example: add / remove field with methods by setting NULL value.
    $document->setField('dummy', 10);
    // This removes the field.
    $document->setField('dummy', NULL);

    // Set a document boost value.
    $document->setFieldBoost('name', 2.5);

    // Set a field boost.
    $document->setFieldBoost('population', 4.5);

    // Add it to the update query and also add a commit.
    $connector = $this->getPantheonSolrConnector();
    $query = $connector->getUpdateQuery();
    $query->addDocument($document);
    // Make a hard commit.
    $query->addCommit();

    // Run it, the result should be a new document in the Solr index.
    return $connector->update($query);
  }

  /**
   * Deletes a single item.
   *
   * @param string $item_id
   *   ID of the item to delete.
   *
   * @return \Solarium\Core\Query\Result\ResultInterface
   *   The result.
   */
  protected function deleteSingleItem(string $item_id): ResultInterface {
    // Add it to the update query and also add a commit.
    $connector = $this->getPantheonSolrConnector();
    $query = $connector->getUpdateQuery();
    $query->addDeleteQuery('id:' . $item_id);
    // Make a hard commit.
    $query->addCommit();
    // Run it, the result should be a new document in the Solr index.
    return $connector->update($query);
  }

}
