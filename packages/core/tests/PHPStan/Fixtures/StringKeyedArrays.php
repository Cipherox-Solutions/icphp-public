<?php

declare(strict_types=1);

namespace Fixture\StringKeyedArrays;

final class Repository
{
    private array $row = ['id' => 1]; // error
    public const array DEFAULTS = ['limit' => 10]; // error
    public const array NAMES = ['a', 'b'];
    private array $cache = [];

    public function __construct(private array $options = ['debug' => false]) // error
    {
    }

    public function find(int $id): array
    {
        return ['id' => $id, 'name' => 'x']; // error
    }

    public function all(): array
    {
        return [['id' => 1], ['id' => 2]]; // error
    }

    public function ids(): array
    {
        return [1, 2, 3];
    }

    public function byId(): array
    {
        return [1 => 'a', 2 => 'b'];
    }

    public function rows(): \Generator
    {
        yield ['id' => 1]; // error
    }

    public function store(): void
    {
        $this->cache = ['key' => 'value']; // error
        $local = ['key' => 'value'];
        $this->send(['key' => $local['key']]);
    }

    public function mapper(): \Closure
    {
        return static fn (int $id): array => ['id' => $id]; // error
    }

    private function send(array $payload): void
    {
    }
}

final class Payload implements \JsonSerializable
{
    public function jsonSerialize(): array
    {
        return ['id' => 1];
    }
}
