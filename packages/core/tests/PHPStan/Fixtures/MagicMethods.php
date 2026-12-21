<?php

declare(strict_types=1);

namespace Fixture\MagicMethods;

final class Bag
{
    public function __get(string $name): mixed // error
    {
        return null;
    }

    public function __set(string $name, mixed $value): void // error
    {
    }

    public function __call(string $name, array $arguments): mixed // error
    {
        return null;
    }

    public static function __callStatic(string $name, array $arguments): mixed // error
    {
        return null;
    }

    public function __toString(): string
    {
        return 'bag';
    }

    public function __invoke(): void
    {
    }
}

#[\AllowDynamicProperties] // error
final class Loose
{
}

final readonly class Point
{
    public function __construct(public int $x, public int $y)
    {
    }
}
