<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\PureCheck;
use Icphp\Core\PHPStan\Rules\PureFunctionRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class PureFunctionRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/Pure.php'], [
            ['Function Fixture\\Pure\\moved() is #[Pure] but has a side effect: property assignment.', 81],
            ['Function Fixture\\Pure\\moved() is #[Pure] but has a side effect: instantiation of class Fixture\\Pure\\Point.', 83],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new PureFunctionRule(new PureCheck($this->createReflectionProvider()));
    }
}
