<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds;

/** A seeder in run order, and whether the ledger already recorded it. */
final readonly class PlannedSeed
{
    public function __construct(public SeedDefinition $definition, public bool $done) {}
}
