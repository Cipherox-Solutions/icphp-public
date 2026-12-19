<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\Rules\SpacesSurfacesRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class SpacesSurfacesRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/Spaces.php'], [
            ['Spaces code in Fixture\\Spaces\\Billing must not depend on Surfaces code: Fixture\\Surfaces\\Http\\Controller.', 18],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new SpacesSurfacesRule('Spaces', 'Surfaces');
    }
}
