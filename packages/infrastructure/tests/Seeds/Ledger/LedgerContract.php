<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Seeds\Ledger;

use Icphp\Core\StringList;
use Icphp\Infrastructure\Seeds\SeedCatalog;
use Icphp\Infrastructure\Seeds\Seeder;
use Icphp\Infrastructure\Seeds\SeedingFailed;
use Icphp\Infrastructure\Seeds\SeedLedger;
use Icphp\Infrastructure\Seeds\Seeds;
use Icphp\Infrastructure\Seeds\SpaceOrder;
use Icphp\Infrastructure\Tests\Fixture\Journal;
use Icphp\Infrastructure\Tests\Fixture\ReferencePlans;
use Icphp\Infrastructure\Tests\Fixture\SamplePayments;
use PHPUnit\Framework\TestCase;

/** What every ledger must do, run against its real storage. */
abstract class LedgerContract extends TestCase
{
    /** A new ledger over the same storage, as the next `seed` process would open it. */
    abstract protected function ledger(): SeedLedger;

    /** A seeder that writes one probe row through the ledger's connection, then fails. */
    abstract protected function failingWriter(): Seeder;

    /** Probe rows left behind; null where the storage has no transactions. */
    abstract protected function probeRows(): ?int;

    final public function testItRecordsWhatRanAcrossProcesses(): void
    {
        $journal = new Journal();
        $catalog = SeedCatalog::of(new ReferencePlans($journal), new SamplePayments($journal));
        self::assertSame([], $this->ledger()->ran()->toArray());

        new Seeds($catalog, SpaceOrder::of('billing'), $this->ledger())->run(new StringList());
        self::assertSame(['billing.reference-plans'], $this->ledger()->ran()->toArray());

        $report = new Seeds($catalog, SpaceOrder::of('billing'), $this->ledger())->run(new StringList('sample'));
        self::assertSame(['billing.sample-payments'], $report->ran->toArray());
        self::assertSame(['billing.reference-plans', 'billing.sample-payments'], $this->ledger()->ran()->toArray());
        self::assertSame(['billing.reference-plans', 'billing.sample-payments'], $journal->entries()->toArray());
    }

    final public function testAFailingSeederIsNeitherRecordedNorCommitted(): void
    {
        try {
            new Seeds(SeedCatalog::of($this->failingWriter()), SpaceOrder::of('probe'), $this->ledger())->run(new StringList());
            self::fail('The writer should fail.');
        } catch (SeedingFailed $error) {
            self::assertSame('Seeder probe.writer failed: probe failure', $error->getMessage());
        }

        self::assertSame([], $this->ledger()->ran()->toArray());
        $rows = $this->probeRows();
        if ($rows !== null) {
            self::assertSame(0, $rows);
        }
    }
}
