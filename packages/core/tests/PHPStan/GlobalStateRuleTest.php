<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\Rules\GlobalStateRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class GlobalStateRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/GlobalState.php'], [
            ['Static property $count is mutable state that outlives the request. Use a constant, an instance property or an injected service.', 9],
            ['The global statement shares state across requests. Inject the value instead.', 15],
            ['A static variable keeps its value across requests in a worker. Use a property of a per-request object instead.', 16],
            ['$GLOBALS shares state across requests. Inject the value instead.', 20],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new GlobalStateRule(new GeneratedFiles());
    }
}
