<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Seeds\Ledger;

use Cycle\Database\Config\DriverConfig;
use Cycle\Database\Config\SQLite\MemoryConnectionConfig;
use Cycle\Database\Config\SQLiteDriverConfig;

final class CycleSqliteLedgerTest extends CycleLedgerContract
{
    #[\Override]
    protected function driver(): DriverConfig
    {
        return new SQLiteDriverConfig(connection: new MemoryConnectionConfig());
    }
}
