<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\Rules\UndeclaredSpaceDependencyRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class UndeclaredSpaceDependencyRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testOnlyDeclaredSpacesMayBeUsed(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/SpaceDependencies.php'], [
            [
                'Space Billing uses space OrderHistory (Fixture\Deps\Spaces\OrderHistory\Order) without declaring it: add #[DependsOn(\'order-history\')] to Fixture\Deps\Spaces\Billing\BillingSpace.',
                52,
            ],
            [
                'Space Reports uses space Billing (Fixture\Deps\Spaces\Billing\Invoice), but has no manifest Fixture\Deps\Spaces\Reports\ReportsSpace to declare #[DependsOn(\'billing\')].',
                66,
            ],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new UndeclaredSpaceDependencyRule($this->createReflectionProvider(), 'Spaces');
    }
}
