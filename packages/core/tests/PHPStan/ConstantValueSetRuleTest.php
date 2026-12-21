<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\Rules\ConstantValueSetRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class ConstantValueSetRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/ConstantSets.php'], [
            ['Constants STATUS_* in Fixture\\ConstantSets\\Order look like a fixed set of values. Use an enum instead.', 9],
            ['Constants PRIORITY_* in Fixture\\ConstantSets\\Order look like a fixed set of values. Use an enum instead.', 11],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new ConstantValueSetRule(new GeneratedFiles());
    }
}
