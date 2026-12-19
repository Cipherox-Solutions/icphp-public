<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\Rules\NoArrayInPublicFunctionRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class NoArrayInPublicFunctionRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/ArrayApi.php'], [
            ['Function Fixture\\ArrayApi\\exported() uses array or iterable in its signature. Use a generated List or Map, or a DTO, instead.', 51],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new NoArrayInPublicFunctionRule(new GeneratedFiles());
    }
}
