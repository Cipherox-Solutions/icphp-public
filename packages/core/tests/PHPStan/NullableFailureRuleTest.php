<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\Rules\NullableFailureRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class NullableFailureRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/warnings-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/NullableFailures.php'], [
            ['A false failure is turned into null. Keep null for real states: return a generated Result, or throw, instead.', 12],
            ['A false failure is turned into null. Keep null for real states: return a generated Result, or throw, instead.', 22],
            ['A false failure is turned into null. Keep null for real states: return a generated Result, or throw, instead.', 32],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new NullableFailureRule(new GeneratedFiles());
    }
}
