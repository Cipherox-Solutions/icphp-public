<?php

declare(strict_types=1);

namespace Fixture\ArrayApi;

interface HasItems
{
    public function items(): array;
}

final class Impl implements HasItems
{
    public array $exposed = [];

    private array $hidden = [];

    public function __construct(public array $promoted, array $plain)
    {
    }

    public function items(): array
    {
        return $this->hidden;
    }

    public function names(array $names): void
    {
    }

    public function maybe(): ?array
    {
        return null;
    }

    public function each(iterable $values): void
    {
    }

    public function fine(int $count): string
    {
        return (string) $count;
    }

    private function inside(array $values): array
    {
        return $values;
    }
}

function exported(array $values): array
{
    return $values;
}

function scalar(int $value): int
{
    return $value;
}
