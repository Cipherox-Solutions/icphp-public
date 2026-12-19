<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\Rules\DtoFinalReadonlyRule;
use Icphp\Core\StringList;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class DtoFinalReadonlyRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/Dto/Dtos.php'], [
            ['DTO Fixture\\Billing\\Dto\\NotReadonly must be a final readonly class.', 14],
            ['DTO Fixture\\Billing\\Dto\\NotFinal must be a final readonly class.', 18],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new DtoFinalReadonlyRule(new StringList('Dto'));
    }
}
