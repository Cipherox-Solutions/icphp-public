<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds;

/** A seeder or the ledger failed; nothing of the failing seeder was recorded. */
final class SeedingFailed extends \RuntimeException
{
    public static function seeder(string $id, \Throwable $previous): self
    {
        return new self(sprintf('Seeder %s failed: %s', $id, $previous->getMessage()), 0, $previous);
    }

    public static function ledger(string $what, \Throwable $previous): self
    {
        return new self(sprintf('The seed ledger could not %s: %s', $what, $previous->getMessage()), 0, $previous);
    }
}
