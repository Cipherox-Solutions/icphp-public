<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\Rules\ServiceStateRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class ServiceStateRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/warnings-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/ServiceState.php'], [
            ['Service Fixture\\ServiceState\\OrderService writes $current in load(); a worker keeps it between requests. Pass the value along, or keep it in a per-request object.', 25],
            ['Service Fixture\\ServiceState\\OrderService writes $seen in load(); a worker keeps it between requests. Pass the value along, or keep it in a per-request object.', 26],
            ['Service Fixture\\ServiceState\\OrderService writes $count in load(); a worker keeps it between requests. Pass the value along, or keep it in a per-request object.', 27],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new ServiceStateRule(new GeneratedFiles());
    }
}
