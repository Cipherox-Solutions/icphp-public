<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Seeds\Ledger;

use Icphp\Infrastructure\Seeds\Attribute\Seed;
use Icphp\Infrastructure\Seeds\Ledger\MongoSeedLedger;
use Icphp\Infrastructure\Seeds\Seeder;
use Icphp\Infrastructure\Seeds\SeedLedger;
use MongoDB\Client;
use MongoDB\Collection;

final class MongoLedgerTest extends LedgerContract
{
    private Collection $collection;
    private bool $ready = false;

    #[\Override]
    protected function setUp(): void
    {
        $client = new Client(sprintf('mongodb://%s:27017', Servers::host('MONGO_HOST')));
        $this->collection = $client->getCollection(Servers::DATABASE, 'icphp_seeds_' . Servers::suffix());
        $this->ready = true;
    }

    #[\Override]
    protected function tearDown(): void
    {
        if ($this->ready) {
            $this->collection->drop();
        }
    }

    #[\Override]
    protected function ledger(): SeedLedger
    {
        return new MongoSeedLedger($this->collection);
    }

    #[\Override]
    protected function failingWriter(): Seeder
    {
        return new #[Seed('probe', 'writer')] readonly class implements Seeder {
            #[\Override]
            public function run(): void
            {
                throw new \RuntimeException('probe failure');
            }
        };
    }

    #[\Override]
    protected function probeRows(): ?int
    {
        return null;
    }
}
