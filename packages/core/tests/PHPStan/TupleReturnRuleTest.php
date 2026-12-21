<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\Rules\TupleReturnRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class TupleReturnRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/warnings-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/TupleReturns.php'], [
            ['A [$value, $error] tuple is returned. Return a generated Result, or throw, instead.', 16],
            ['A [$value, $error] tuple is returned. Return a generated Result, or throw, instead.', 19],
            ['A [$value, $error] tuple is returned. Return a generated Result, or throw, instead.', 21],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new TupleReturnRule(new GeneratedFiles());
    }
}
