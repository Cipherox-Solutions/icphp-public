<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Seeds\Ledger;

use Cycle\Database\Config\DriverConfig;
use Cycle\Database\Config\Postgres\TcpConnectionConfig;
use Cycle\Database\Config\PostgresDriverConfig;

final class CyclePostgresLedgerTest extends CycleLedgerContract
{
    #[\Override]
    protected function driver(): DriverConfig
    {
        return new PostgresDriverConfig(connection: new TcpConnectionConfig(database: Servers::DATABASE, host: Servers::host('POSTGRES_HOST'), user: Servers::USER, password: Servers::PASSWORD));
    }
}
