<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\Rules\NoTypeDocblockRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class NoTypeDocblockRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/Docblocks.php'], [
            ['Docblock tag @var states a type in hand-written code. Use a native type, or a generated List, Map or Result, instead.', 14],
            ['Docblock tag @param states a type in hand-written code. Use a native type, or a generated List, Map or Result, instead.', 18],
            ['Docblock tag @return states a type in hand-written code. Use a native type, or a generated List, Map or Result, instead.', 19],
            ['Docblock tag @throws states a type in hand-written code. Use #[Throws(...)] instead.', 26],
            ['Docblock tag @phpstan-return states a type in hand-written code. Use a native type, or a generated List, Map or Result, instead.', 32],
        ]);
    }

    public function testSkipsGeneratedFiles(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/GeneratedDocblocks.php'], []);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new NoTypeDocblockRule(new GeneratedFiles());
    }
}
