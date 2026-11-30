<?php

declare(strict_types=1);

namespace Drupal\Tests\search_api_pantheon\Unit;

use Drupal\search_api_pantheon\Command\SelectCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Attribute\Option;

/**
 * Tests that the dr select options match the Drush select options.
 */
final class SelectCommandTest extends TestCase {

  /**
   * Tests option names and defaults.
   */
  public function testOptionNamesAndDefaults(): void {
    $expected = [
      'wt' => ['wt', 'json'],
      'rows' => ['rows', 10],
      'qf' => ['qf', ''],
      'defType' => ['defType', 'edismax'],
      'omitHeader' => ['omitHeader', 'true'],
      'fields' => ['fields', 'ss_search_api_id,ss_search_api_language,score,hash'],
    ];
    $actual = [];
    foreach ((new \ReflectionMethod(SelectCommand::class, '__invoke'))->getParameters() as $parameter) {
      $attributes = $parameter->getAttributes(Option::class);
      if ($attributes) {
        $actual[$parameter->getName()] = [$attributes[0]->newInstance()->name, $parameter->getDefaultValue()];
      }
    }
    $this->assertSame($expected, $actual);
  }

}
