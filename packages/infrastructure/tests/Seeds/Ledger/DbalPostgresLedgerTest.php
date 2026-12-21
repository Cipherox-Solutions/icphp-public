<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Seeds\Ledger;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;

final class DbalPostgresLedgerTest extends DbalLedgerContract
{
    #[\Override]
    protected function connect(): Connection
    {
        return DriverManager::getConnection(['driver' => 'pdo_pgsql', 'host' => Servers::host('POSTGRES_HOST'), 'user' => Servers::USER, 'password' => Servers::PASSWORD, 'dbname' => Servers::DATABASE]);
    }
}
