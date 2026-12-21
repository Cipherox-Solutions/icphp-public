<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds\Ledger;

use Icphp\Core\Attribute\Mutable;
use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringList;
use Icphp\Infrastructure\Seeds\SeedDefinition;
use Icphp\Infrastructure\Seeds\SeedingFailed;
use Icphp\Infrastructure\Seeds\SeedLedger;

/** An in-memory ledger for tests: records in this object only. */
#[Mutable]
final class MemorySeedLedger implements SeedLedger
{
    private StringList $ran;

    public function __construct(string ...$ran)
    {
        $this->ran = new StringList(...$ran);
    }

    #[\Override]
    public function ran(): StringList
    {
        return $this->ran;
    }

    #[\Override]
    #[Throws(SeedingFailed::class)]
    public function run(SeedDefinition $seed): void
    {
        try {
            $seed->seeder->run();
        } catch (\Throwable $error) {
            throw SeedingFailed::seeder($seed->id, $error);
        }
        $this->ran = $this->ran->with($seed->id);
    }
}
