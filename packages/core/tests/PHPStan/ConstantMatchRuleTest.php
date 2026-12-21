<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\Rules\ConstantMatchRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class ConstantMatchRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/ConstantSets.php'], [
            ['This match compares against constants of Fixture\\ConstantSets\\Order as a fixed set of values. Use an enum instead.', 24],
            ['This switch compares against constants of Fixture\\ConstantSets\\Order as a fixed set of values. Use an enum instead.', 68],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new ConstantMatchRule(new GeneratedFiles());
    }
}
