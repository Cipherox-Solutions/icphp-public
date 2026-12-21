<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\Rules\UnmappedInputRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class UnmappedInputRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/warnings-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/UnmappedInput.php'], [
            ['Outside input ($_GET) is used as a raw array. Map it to a DTO with Valinor at the boundary.', 27],
            ['Outside input (json_decode() into an array) is used as a raw array. Map it to a DTO with Valinor at the boundary.', 28],
            ['Outside input (json_decode() into an array) is used as a raw array. Map it to a DTO with Valinor at the boundary.', 29],
            ['Outside input ($_POST) is used as a raw array. Map it to a DTO with Valinor at the boundary.', 31],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new UnmappedInputRule(new GeneratedFiles());
    }
}
