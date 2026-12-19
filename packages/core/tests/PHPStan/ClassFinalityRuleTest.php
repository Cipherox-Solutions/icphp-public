<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\Rules\ClassFinalityRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class ClassFinalityRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/Finality.php'], [
            ['Class Fixture\\Finality\\Plain must be final, abstract, or marked #[Open] to allow subclasses.', 22],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new ClassFinalityRule();
    }
}
