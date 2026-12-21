<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\PureCheck;
use Icphp\Core\PHPStan\Rules\PureMethodRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class PureMethodRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/Pure.php'], [
            ['Method Fixture\\Pure\\Vector::logged() is #[Pure] but has a side effect: echo.', 31],
            ['Method Fixture\\Pure\\Vector::logged() is #[Pure] but has a side effect: call to method Fixture\\Pure\\Vector::unknown().', 33],
            ['Method Fixture\\Pure\\Vector::written() is #[Pure] but has a side effect: call to function file_put_contents().', 39],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new PureMethodRule(new PureCheck($this->createReflectionProvider()));
    }
}
