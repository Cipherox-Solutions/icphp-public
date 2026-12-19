<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\Throws\MissingFunctionThrowsRule;
use PHPStan\Rules\Exceptions\MissingCheckedExceptionInThrowsCheck;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class MissingFunctionThrowsRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/Throws.php'], [
            ['Function Fixture\\Throws\\callsRiskyFunction() throws checked exception Fixture\\Throws\\Boom but does not declare it. Add #[Throws(Fixture\\Throws\\Boom::class)].', 83],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new MissingFunctionThrowsRule(self::getContainer()->getByType(MissingCheckedExceptionInThrowsCheck::class));
    }
}
