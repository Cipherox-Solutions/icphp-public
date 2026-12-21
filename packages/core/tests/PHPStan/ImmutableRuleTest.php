<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\PHPStan;

use Icphp\Core\PHPStan\GeneratedFiles;
use Icphp\Core\PHPStan\ImmutableTypes;
use Icphp\Core\PHPStan\Rules\ImmutableRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

final class ImmutableRuleTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/rules-test.neon'];
    }

    public function testRule(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/Immutables.php'], [
            ['Fixture\\Immutables\\Counter is #[Immutable], but property $value is not readonly or holds a mutable type. Make it readonly and use scalars, enums, DateTimeImmutable, generated collections or other immutable classes.', 31],
            ['Fixture\\Immutables\\Holder is #[Immutable], but property $at is not readonly or holds a mutable type. Make it readonly and use scalars, enums, DateTimeImmutable, generated collections or other immutable classes.', 37],
            ['Fixture\\Immutables\\Bag is #[Immutable], but property $items is not readonly or holds a mutable type. Make it readonly and use scalars, enums, DateTimeImmutable, generated collections or other immutable classes.', 53],
            ['Fixture\\Immutables\\Wrapper is #[Immutable], but property $codes is not readonly or holds a mutable type. Make it readonly and use scalars, enums, DateTimeImmutable, generated collections or other immutable classes.', 61],
            ['Fixture\\Immutables\\Blob is #[Immutable], but property $size is not readonly or holds a mutable type. Make it readonly and use scalars, enums, DateTimeImmutable, generated collections or other immutable classes.', 77],
            ['Fixture\\Immutables\\Statics is #[Immutable], but property $shared is not readonly or holds a mutable type. Make it readonly and use scalars, enums, DateTimeImmutable, generated collections or other immutable classes.', 87],
            ['Fixture\\Immutables\\HandHolder is #[Immutable], but property $list is not readonly or holds a mutable type. Make it readonly and use scalars, enums, DateTimeImmutable, generated collections or other immutable classes.', 122],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new ImmutableRule(new ImmutableTypes(new GeneratedFiles()));
    }
}
