<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Seeds\Ledger;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;

final class DbalMysqlLedgerTest extends DbalLedgerContract
{
    #[\Override]
    protected function connect(): Connection
    {
        return DriverManager::getConnection(['driver' => 'pdo_mysql', 'host' => Servers::host('MYSQL_HOST'), 'user' => Servers::USER, 'password' => Servers::PASSWORD, 'dbname' => Servers::DATABASE]);
    }
}
