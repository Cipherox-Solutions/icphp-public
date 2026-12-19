<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\Throws\MissingMethodThrowsRule;
use PHPStan\Rules\Exceptions\MissingCheckedExceptionInThrowsCheck;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class MissingMethodThrowsRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/Throws.php'], [
            ['Method Fixture\\Throws\\Service::undeclared() throws checked exception Fixture\\Throws\\Boom but does not declare it. Add #[Throws(Fixture\\Throws\\Boom::class)].', 37],
            ['Method Fixture\\Throws\\Service::callsRisky() throws checked exception Fixture\\Throws\\Boom but does not declare it. Add #[Throws(Fixture\\Throws\\Boom::class)].', 42],
            ['Method Fixture\\Throws\\Service::callsRiskyStatic() throws checked exception Fixture\\Throws\\Boom but does not declare it. Add #[Throws(Fixture\\Throws\\Boom::class)].', 47],
            ['Method Fixture\\Throws\\Service::constructs() throws checked exception Fixture\\Throws\\Boom but does not declare it. Add #[Throws(Fixture\\Throws\\Boom::class)].', 52],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new MissingMethodThrowsRule(self::getContainer()->getByType(MissingCheckedExceptionInThrowsCheck::class));
    }
}
