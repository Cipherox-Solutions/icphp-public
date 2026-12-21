<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringList;

/** The database record of seeders that ran. */
interface SeedLedger
{
    /** Ids of the seeders already recorded. */
    #[Throws(SeedingFailed::class)]
    public function ran(): StringList;

    /** Runs the seeder and records it; on a store with transactions both happen or neither does. */
    #[Throws(SeedingFailed::class)]
    public function run(SeedDefinition $seed): void;
}
