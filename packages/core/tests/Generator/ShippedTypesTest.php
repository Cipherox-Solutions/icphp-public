<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Generator;

use Icphp\Core\Generator\Config;
use Icphp\Core\Generator\Generator;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/** Committed generated code must match what the generator writes today. */
final class ShippedTypesTest extends TestCase
{
    #[TestWith([''])]
    #[TestWith(['/tests/Fixtures/Runtime'])]
    public function testCommittedGeneratedTypesAreUpToDate(string $project): void
    {
        $report = Generator::create(Config::load(dirname(__DIR__, 2) . $project))->check();

        self::assertTrue($report->isClean(), $report->summary());
    }
}
