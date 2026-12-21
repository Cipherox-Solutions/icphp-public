<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Seeds\Ledger;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\DriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use Icphp\Infrastructure\Seeds\Attribute\Seed;
use Icphp\Infrastructure\Seeds\Ledger\CycleSeedLedger;
use Icphp\Infrastructure\Seeds\Seeder;
use Icphp\Infrastructure\Seeds\SeedLedger;

abstract class CycleLedgerContract extends LedgerContract
{
    private DatabaseInterface $database;
    private bool $ready = false;
    private string $table;
    private string $probe;

    abstract protected function driver(): DriverConfig;

    #[\Override]
    final protected function setUp(): void
    {
        $manager = new DatabaseManager(new DatabaseConfig([
            'default' => 'default',
            'databases' => ['default' => ['connection' => 'main']],
            'connections' => ['main' => $this->driver()],
        ]));
        $this->database = $manager->database('default');
        $suffix = Servers::suffix();
        $this->table = 'icphp_seeds_' . $suffix;
        $this->probe = 'probe_' . $suffix;
        $this->database->execute(sprintf('CREATE TABLE %s (id INT NOT NULL)', $this->probe));
        $this->ready = true;
    }

    #[\Override]
    final protected function tearDown(): void
    {
        if (!$this->ready) {
            return;
        }
        // Reconnecting first releases SQLite's statement locks; an in-memory database is simply gone.
        $this->database->getDriver()->disconnect();
        foreach ([$this->table, $this->probe] as $table) {
            $this->database->execute(sprintf('DROP TABLE IF EXISTS %s', $table));
        }
        $this->database->getDriver()->disconnect();
    }

    #[\Override]
    final protected function ledger(): SeedLedger
    {
        return new CycleSeedLedger($this->database, $this->table);
    }

    #[\Override]
    final protected function failingWriter(): Seeder
    {
        return new #[Seed('probe', 'writer')] readonly class ($this->database, $this->probe) implements Seeder {
            public function __construct(private DatabaseInterface $database, private string $probe) {}

            #[\Override]
            public function run(): void
            {
                $this->database->insert($this->probe)->values(['id' => 1])->run();
                throw new \RuntimeException('probe failure');
            }
        };
    }

    #[\Override]
    final protected function probeRows(): int
    {
        return $this->database->select()->from($this->probe)->count();
    }
}
