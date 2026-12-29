<?php

declare(strict_types=1);

namespace Drupal\Tests\search_api_pantheon\Unit;

use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\search_api_pantheon\Cli\DiagnoseTrait;
use Drupal\search_api_pantheon\GetPantheonSolrServerTrait;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests the shared diagnose logic.
 */
final class DiagnoseTraitTest extends TestCase {

  /**
   * Scratch directory for fixture files.
   */
  private string $dir;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->dir = sys_get_temp_dir() . '/sapp_diag_' . uniqid();
    mkdir($this->dir . '/web', 0777, TRUE);
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    foreach (glob($this->dir . '/{,web/}*.yml', GLOB_BRACE) as $file) {
      unlink($file);
    }
    rmdir($this->dir . '/web');
    rmdir($this->dir);
    parent::tearDown();
  }

  /**
   * Builds an object using the traits under test.
   */
  private function subject(?EntityStorageInterface $storage = NULL): object {
    return new class($storage) {

      use GetPantheonSolrServerTrait;
      use DiagnoseTrait {
        runDiagnose as public;
      }

      public function __construct(?EntityStorageInterface $storage) {
        if ($storage) {
          $this->storage = $storage;
        }
      }

    };
  }

  /**
   * Tests that a supported version in pantheon.yml passes.
   */
  public function testPantheonYmlInRoot(): void {
    file_put_contents($this->dir . '/web/pantheon.yml', "search:\n  version: 9\n");
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->once())->method('notice')->with($this->stringContains('looks ok'));
    $this->subject()->verifyYamlFiles($this->dir . '/web', $logger);
  }

  /**
   * Tests the parent directory fallback for pantheon.yml.
   */
  public function testPantheonYmlParentFallback(): void {
    file_put_contents($this->dir . '/pantheon.yml', "search:\n  version: 8\n");
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->once())->method('notice');
    $this->subject()->verifyYamlFiles($this->dir . '/web', $logger);
  }

  /**
   * Tests that pantheon.upstream.yml supplies the version when needed.
   */
  public function testUpstreamFallback(): void {
    file_put_contents($this->dir . '/web/pantheon.yml', "api_version: 1\n");
    file_put_contents($this->dir . '/pantheon.upstream.yml', "search:\n  version: 9\n");
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->once())->method('notice');
    $this->subject()->verifyYamlFiles($this->dir . '/web', $logger);
  }

  /**
   * Tests that missing files throw.
   */
  public function testNoYamlFiles(): void {
    $this->expectExceptionMessage('Unable to find pantheon.yml or pantheon.upstream.yml');
    $this->subject()->verifyYamlFiles($this->dir . '/web', $this->createMock(LoggerInterface::class));
  }

  /**
   * Tests that a missing search version throws.
   */
  public function testMissingVersion(): void {
    file_put_contents($this->dir . '/web/pantheon.yml', "api_version: 1\n");
    $this->expectExceptionMessage('Unable to find search.version');
    $this->subject()->verifyYamlFiles($this->dir . '/web', $this->createMock(LoggerInterface::class));
  }

  /**
   * Tests that an unsupported search version throws.
   */
  public function testUnsupportedVersion(): void {
    file_put_contents($this->dir . '/web/pantheon.yml', "search:\n  version: 7\n");
    $this->expectExceptionMessage('Unsupported search.version');
    $this->subject()->verifyYamlFiles($this->dir . '/web', $this->createMock(LoggerInterface::class));
  }

  /**
   * Tests that a failure is logged at error level and returns 1.
   */
  public function testCatchPathReturnsOneAndLogsError(): void {
    file_put_contents($this->dir . '/web/pantheon.yml', "search:\n  version: 9\n");
    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('getQuery')->willThrowException(new \RuntimeException('lookup failed'));
    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->once())->method('error')->with($this->stringContains('lookup failed'));

    $this->assertSame(1, $this->subject($storage)->runDiagnose($this->dir . '/web', $logger));
  }

}
