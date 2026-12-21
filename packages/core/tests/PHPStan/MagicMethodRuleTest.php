<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\Rules\MagicMethodRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class MagicMethodRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/MagicMethods.php'], [
            ['Magic method __get() hides members from the type checker. Declare real properties and methods instead.', 9],
            ['Magic method __set() hides members from the type checker. Declare real properties and methods instead.', 14],
            ['Magic method __call() hides members from the type checker. Declare real properties and methods instead.', 18],
            ['Magic method __callStatic() hides members from the type checker. Declare real properties and methods instead.', 23],
            ['#[\\AllowDynamicProperties] lets properties appear at runtime. Declare every property instead.', 38],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new MagicMethodRule(new GeneratedFiles());
    }
}
