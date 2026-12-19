<?php

declare(strict_types=1);

namespace Fixture\FailureReturns;

final class Reader
{
    public function read(string $path): string|false
    {
        return file_get_contents($path);
    }

    public function parse(string $json): ?int
    {
        try {
            return (int) json_decode($json, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
    }

    public function nested(): ?\Closure
    {
        try {
            return null;
        } catch (\Throwable) {
            return static function (): ?int {
                return null;
            };
        }
    }

    public function honest(string $path): ?string
    {
        return is_file($path) ? $path : null;
    }
}

function find(int $id): int|false
{
    return $id > 0 ? $id : false;
}
