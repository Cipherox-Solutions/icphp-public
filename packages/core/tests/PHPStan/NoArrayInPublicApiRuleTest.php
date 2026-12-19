<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\Rules\NoArrayInPublicApiRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class NoArrayInPublicApiRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/ArrayApi.php'], [
            ['Fixture\\ArrayApi\\HasItems::items() return type uses array or iterable in a public signature. Use a generated List or Map, or a DTO, instead.', 9],
            ['Fixture\\ArrayApi\\Impl::__construct() parameter $plain uses array or iterable in a public signature. Use a generated List or Map, or a DTO, instead.', 18],
            ['Fixture\\ArrayApi\\Impl::__construct() parameter $promoted uses array or iterable in a public signature. Use a generated List or Map, or a DTO, instead.', 18],
            ['Fixture\\ArrayApi\\Impl::names() parameter $names uses array or iterable in a public signature. Use a generated List or Map, or a DTO, instead.', 27],
            ['Fixture\\ArrayApi\\Impl::maybe() return type uses array or iterable in a public signature. Use a generated List or Map, or a DTO, instead.', 31],
            ['Fixture\\ArrayApi\\Impl::each() parameter $values uses array or iterable in a public signature. Use a generated List or Map, or a DTO, instead.', 36],
        ]);
    }

    public function testSkipsGeneratedFiles(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/GeneratedDocblocks.php'], []);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new NoArrayInPublicApiRule(new GeneratedFiles());
    }
}
