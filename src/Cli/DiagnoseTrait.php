<?php

namespace Drupal\search_api_pantheon\Cli;

use Drupal\Core\Link;
use Drupal\search_api_pantheon\Plugin\SolrConnector\PantheonSolrConnector;
use Drupal\search_api_solr\Plugin\search_api\backend\SearchApiSolrBackend;
use Psr\Log\LoggerInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * Shared diagnose logic for the Drush and dr commands.
 *
 * Classes using this trait must also use GetPantheonSolrServerTrait.
 */
trait DiagnoseTrait {

  /**
   * Runs the diagnose checks.
   *
   * @return int
   *   0 on success, 1 on failure.
   */
  protected function runDiagnose(string $drupalRoot, LoggerInterface $logger): int {
    try {
      $this->verifyYamlFiles($drupalRoot, $logger);
      $backend = $this->getPantheonSolrServer()->getBackend();
      assert($backend instanceof SearchApiSolrBackend);
      $connector = $backend->getSolrConnector();
      $logger->notice('Pantheon connector found {var}', [
        'var' => $connector instanceof PantheonSolrConnector ? '✅' : '❌',
      ]);
      if (!$connector instanceof PantheonSolrConnector) {
        return 0;
      }
      $endpoint = $connector->getEndpoint();
      $logger->notice('Index SCHEME Value: ' . $endpoint->getScheme());
      $logger->notice('Index HOST Value: ' . $endpoint->getHost());
      $logger->notice('Index PORT Value: ' . $endpoint->getPort());
      $logger->notice('Index PATH Value: ' . $endpoint->getPath());
      $logger->notice('Index CORE Value: ' . $endpoint->getCore());
      $this->logPingStatus($connector, $logger);
      $this->logBackendSettings($backend, $logger);
    }
    catch (\Throwable $t) {
      $logger->error($t->getMessage());
      $logger->debug($t->getTraceAsString());
      return 1;
    }
    $logger->notice("If there's an issue with the connection, it would have shown up here. You should be good to go!");
    return 0;
  }

  /**
   * Log ping status.
   */
  protected function logPingStatus(PantheonSolrConnector $connector, LoggerInterface $logger): void {
    $response = $connector->pingServer();
    $logger->notice('Ping Received Response? {var}', [
      'var' => $response !== FALSE ? '✅' : '❌',
    ]);
  }

  /**
   * Log backend settings.
   */
  protected function logBackendSettings(SearchApiSolrBackend $backend, LoggerInterface $logger): void {
    foreach ($backend->viewSettings() as $setting) {
      // Convert the Link object into its URL string.
      if (isset($setting['info']) && $setting['info'] instanceof Link) {
        $setting['info'] = $setting['info']->getUrl()->toString();
      }
      // Strip unwanted HTML tags from the label.
      if (isset($setting['label'])) {
        $setting['label'] = strip_tags((string) $setting['label']);
      }
      if (isset($setting['status'])) {
        $setting['status'] = ['ok' => '✅', 'error' => '❌'][$setting['status']];
        $logger->notice('{label}: {info} {status}', $setting);
      }
      else {
        $logger->notice('{label}: {info}', $setting);
      }
    }
  }

  /**
   * Verifies the pantheon.yml search version.
   *
   * @SuppressWarnings(PHPMD.CyclomaticComplexity)
   * @SuppressWarnings(PHPMD.NPathComplexity)
   */
  public function verifyYamlFiles(string $drupalRoot, LoggerInterface $logger): void {
    $pantheon_yml_contents = '';
    if (file_exists($drupalRoot . '/pantheon.yml')) {
      $pantheon_yml_contents = file_get_contents($drupalRoot . '/pantheon.yml');
    }
    elseif (file_exists($drupalRoot . '/../pantheon.yml')) {
      $pantheon_yml_contents = file_get_contents($drupalRoot . '/../pantheon.yml');
    }
    $pantheon_upstream_yml_contents = '';
    if (file_exists($drupalRoot . '/pantheon.upstream.yml')) {
      $pantheon_upstream_yml_contents = file_get_contents($drupalRoot . '/pantheon.upstream.yml');
    }
    elseif (file_exists($drupalRoot . '/../pantheon.upstream.yml')) {
      $pantheon_upstream_yml_contents = file_get_contents($drupalRoot . '/../pantheon.upstream.yml');
    }
    if (!$pantheon_yml_contents && !$pantheon_upstream_yml_contents) {
      throw new \Exception('Unable to find pantheon.yml or pantheon.upstream.yml');
    }
    $pantheon_yml = Yaml::parse($pantheon_yml_contents);
    $pantheon_upstream_yml = Yaml::parse($pantheon_upstream_yml_contents);
    if (empty($pantheon_yml['search']['version'])) {
      // Merge from pantheon_upstream as fallback.
      if (!empty($pantheon_upstream_yml['search']['version'])) {
        $pantheon_yml['search']['version'] = $pantheon_upstream_yml['search']['version'];
      }
    }
    if (empty($pantheon_yml['search']['version'])) {
      // If still empty, throw an exception.
      throw new \Exception('Unable to find search.version in pantheon.yml or pantheon.upstream.yml');
    }

    if (!in_array($pantheon_yml['search']['version'], ['8', '9'])) {
      throw new \Exception('Unsupported search.version in pantheon.yml or pantheon.upstream.yml.');
    }
    $logger->notice('Pantheon.yml file looks ok ✅');
  }

}
