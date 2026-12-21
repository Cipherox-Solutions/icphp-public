<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Seeds\Ledger;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\AbstractAsset;
use Icphp\Infrastructure\Seeds\Attribute\Seed;
use Icphp\Infrastructure\Seeds\Ledger\DbalSeedLedger;
use Icphp\Infrastructure\Seeds\Seeder;
use Icphp\Infrastructure\Seeds\SeedLedger;

abstract class DbalLedgerContract extends LedgerContract
{
    private Connection $connection;
    private bool $ready = false;
    private string $table;
    private string $probe;

    abstract protected function connect(): Connection;

    #[\Override]
    final protected function setUp(): void
    {
        $this->connection = $this->connect();
        $suffix = Servers::suffix();
        $this->table = 'icphp_seeds_' . $suffix;
        $this->probe = 'probe_' . $suffix;
        // As generated apps do, so migrations leave the ledger alone.
        $this->connection->getConfiguration()->setSchemaAssetsFilter(
            fn(string|AbstractAsset $asset): bool => match (true) {
                $asset instanceof AbstractAsset => $asset->getName() !== $this->table,
                default => $asset !== $this->table,
            },
        );
        $this->connection->executeStatement(sprintf('CREATE TABLE %s (id INT NOT NULL)', $this->probe));
        $this->ready = true;
    }

    #[\Override]
    final protected function tearDown(): void
    {
        if (!$this->ready) {
            return;
        }
        foreach ([$this->table, $this->probe] as $table) {
            $this->connection->executeStatement(sprintf('DROP TABLE IF EXISTS %s', $table));
        }
        $this->connection->close();
    }

    #[\Override]
    final protected function ledger(): SeedLedger
    {
        return new DbalSeedLedger($this->connection, $this->table);
    }

    #[\Override]
    final protected function failingWriter(): Seeder
    {
        return new #[Seed('probe', 'writer')] readonly class ($this->connection, $this->probe) implements Seeder {
            public function __construct(private Connection $connection, private string $probe) {}

            #[\Override]
            public function run(): void
            {
                $this->connection->insert($this->probe, ['id' => 1]);
                throw new \RuntimeException('probe failure');
            }
        };
    }

    #[\Override]
    final protected function probeRows(): int
    {
        $count = $this->connection->fetchOne(sprintf('SELECT COUNT(*) FROM %s', $this->probe));
        if (!is_numeric($count)) {
            self::fail('COUNT(*) gave no number.');
        }

        return (int) $count;
    }
}
