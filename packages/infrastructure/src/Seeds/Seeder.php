<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds;

use Icphp\Core\Attribute\Throws;

/** Writes data once. Mark the class with #[Seed]; the ledger records it after run() returns. */
interface Seeder
{
    #[Throws(\Exception::class)]
    public function run(): void;
}
