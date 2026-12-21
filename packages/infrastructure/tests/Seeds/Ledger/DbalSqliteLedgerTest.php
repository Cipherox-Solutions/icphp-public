<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Seeds\Ledger;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;

final class DbalSqliteLedgerTest extends DbalLedgerContract
{
    #[\Override]
    protected function connect(): Connection
    {
        return DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
    }
}
