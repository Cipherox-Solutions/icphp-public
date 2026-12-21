<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\Rules\StringKeyedArrayRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class StringKeyedArrayRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/StringKeyedArrays.php'], [
            ['A string-keyed array as a property default is data without a type. Use a final readonly DTO instead.', 9],
            ['A string-keyed array as a constant is data without a type. Use a final readonly DTO instead.', 10],
            ['A string-keyed array as a property default is data without a type. Use a final readonly DTO instead.', 14],
            ['A string-keyed array returned is data without a type. Use a final readonly DTO instead.', 20],
            ['A string-keyed array returned is data without a type. Use a final readonly DTO instead.', 25],
            ['A string-keyed array yielded is data without a type. Use a final readonly DTO instead.', 40],
            ['A string-keyed array stored in a property is data without a type. Use a final readonly DTO instead.', 45],
            ['A string-keyed array returned is data without a type. Use a final readonly DTO instead.', 52],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new StringKeyedArrayRule(new GeneratedFiles());
    }
}
