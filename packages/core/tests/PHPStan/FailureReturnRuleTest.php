<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\Rules\FailureReturnRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class FailureReturnRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/FailureReturns.php'], [
            ['Return type includes false as a failure value. Return a generated Result, or throw, instead.', 9],
            ['A catch block returns null or false as a failure value. Return a generated Result, or rethrow, instead.', 19],
            ['Return type includes false as a failure value. Return a generated Result, or throw, instead.', 40],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new FailureReturnRule(new GeneratedFiles());
    }
}
