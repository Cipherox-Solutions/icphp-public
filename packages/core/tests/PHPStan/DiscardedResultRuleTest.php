<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\Rules\DiscardedResultRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class DiscardedResultRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/DiscardedResults.php'], [
            ['The Fixture\\DiscardedResults\\SaveResult this call returns is discarded. Check it with isOk() or isErr().', 40],
            ['The Fixture\\DiscardedResults\\SaveResult this call returns is discarded. Check it with isOk() or isErr().', 41],
            ['The Fixture\\DiscardedResults\\SaveResult this call returns is discarded. Check it with isOk() or isErr().', 42],
            ['The Fixture\\DiscardedResults\\SaveResult this call returns is discarded. Check it with isOk() or isErr().', 43],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new DiscardedResultRule();
    }
}
