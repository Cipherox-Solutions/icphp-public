<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Seeds\Ledger;

use Cycle\Database\Config\DriverConfig;
use Cycle\Database\Config\MySQL\TcpConnectionConfig;
use Cycle\Database\Config\MySQLDriverConfig;

final class CycleMysqlLedgerTest extends CycleLedgerContract
{
    #[\Override]
    protected function driver(): DriverConfig
    {
        return new MySQLDriverConfig(connection: new TcpConnectionConfig(database: Servers::DATABASE, host: Servers::host('MYSQL_HOST'), port: 3306, user: Servers::USER, password: Servers::PASSWORD));
    }
}
