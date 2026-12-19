<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\Rules\NoArrayPublicPropertyRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class NoArrayPublicPropertyRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/ArrayApi.php'], [
            ['Public property Fixture\\ArrayApi\\Impl::$exposed is array or iterable. Use a generated List or Map, or a DTO, instead.', 14],
        ]);
    }

    public function testSkipsGeneratedFiles(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/GeneratedDocblocks.php'], []);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new NoArrayPublicPropertyRule(new GeneratedFiles());
    }
}
