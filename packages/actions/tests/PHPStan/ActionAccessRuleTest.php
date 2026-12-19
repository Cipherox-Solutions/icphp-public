<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests\PHPStan;

use Icphp\Actions\PHPStan\ActionAccessRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class ActionAccessRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testEveryActionStatesItsAccess(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/Actions.php'], [
            ['Action Fixture\\Billing\\Unguarded has neither #[Permission] nor #[PublicAccess]; every action must say who may call it.', 32],
            ['Action Fixture\\Billing\\Both has both #[Permission] and #[PublicAccess]; keep one.', 41],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new ActionAccessRule();
    }
}
