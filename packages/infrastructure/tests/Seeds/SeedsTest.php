<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Seeds;

use Icphp\Core\Space\SpaceRegistry;
use Icphp\Core\StringList;
use Icphp\Infrastructure\Seeds\Attribute\Seed;
use Icphp\Infrastructure\Seeds\Ledger\MemorySeedLedger;
use Icphp\Infrastructure\Seeds\SeedCatalog;
use Icphp\Infrastructure\Seeds\SeedingFailed;
use Icphp\Infrastructure\Seeds\Seeds;
use Icphp\Infrastructure\Seeds\SpaceOrder;
use Icphp\Infrastructure\Tests\Fixture\AdminAccount;
use Icphp\Infrastructure\Tests\Fixture\BrokenSeeder;
use Icphp\Infrastructure\Tests\Fixture\DemoAccounts;
use Icphp\Infrastructure\Tests\Fixture\Journal;
use Icphp\Infrastructure\Tests\Fixture\ReferencePlans;
use Icphp\Infrastructure\Tests\Fixture\SamplePayments;
use Icphp\Infrastructure\Tests\Fixture\Unmarked;
use PHPUnit\Framework\TestCase;

final class SeedsTest extends TestCase
{
    private Journal $journal;
    private MemorySeedLedger $ledger;
    private Seeds $seeds;

    #[\Override]
    protected function setUp(): void
    {
        $this->journal = new Journal();
        $this->ledger = new MemorySeedLedger();
        $this->seeds = new Seeds(
            SeedCatalog::of(new SamplePayments($this->journal), new ReferencePlans($this->journal), new DemoAccounts($this->journal), new AdminAccount($this->journal)),
            SpaceOrder::of('accounts', 'billing'),
            $this->ledger,
        );
    }

    public function testBaseSeedersRunAloneInSpaceOrder(): void
    {
        $report = $this->seeds->run(new StringList());

        self::assertSame(['accounts.admin', 'billing.reference-plans'], $this->journal->entries()->toArray());
        self::assertSame(['accounts.admin', 'billing.reference-plans'], $report->ran->toArray());
        self::assertSame([], $report->skipped->toArray());
    }

    public function testAContextAddsItsSeedersAfterEachSpacesBaseData(): void
    {
        $this->seeds->run(new StringList('sample', 'demo'));

        self::assertSame(
            ['accounts.admin', 'accounts.demo', 'billing.reference-plans', 'billing.sample-payments'],
            $this->journal->entries()->toArray(),
        );
    }

    public function testEachSeederRunsOnce(): void
    {
        $this->seeds->run(new StringList());
        $report = $this->seeds->run(new StringList('sample'));

        self::assertSame(['billing.sample-payments'], $report->ran->toArray());
        self::assertSame(['accounts.admin', 'billing.reference-plans'], $report->skipped->toArray());
        self::assertSame(3, $this->journal->entries()->count());
        self::assertSame([], $this->seeds->run(new StringList('sample'))->ran->toArray());
    }

    public function testThePlanMarksWhatRan(): void
    {
        $this->seeds->run(new StringList());
        $plan = [];
        foreach ($this->seeds->plan(new StringList('sample')) as $planned) {
            $plan[$planned->definition->id] = $planned->done;
        }

        self::assertSame(['accounts.admin' => true, 'billing.reference-plans' => true, 'billing.sample-payments' => false], $plan);
        self::assertSame(['base', 'demo', 'sample'], $this->seeds->catalog()->contexts()->toArray());
    }

    public function testAnUnknownContextFails(): void
    {
        $this->expectExceptionObject(new \InvalidArgumentException('Unknown seed context "sampel"; known: base, demo, sample.'));

        $this->seeds->run(new StringList('sampel'));
    }

    public function testAFailingSeederStopsTheRunAndIsNotRecorded(): void
    {
        $seeds = new Seeds(SeedCatalog::of(new BrokenSeeder(), new ReferencePlans($this->journal)), SpaceOrder::of('billing'), $this->ledger);

        try {
            $seeds->run(new StringList());
            self::fail('The broken seeder should fail.');
        } catch (SeedingFailed $error) {
            self::assertSame('Seeder billing.broken failed: the plans table is missing', $error->getMessage());
        }
        self::assertSame([], $this->ledger->ran()->toArray());
        self::assertSame([], $this->journal->entries()->toArray());
    }

    public function testASpaceMissingFromTheOrderFails(): void
    {
        $seeds = new Seeds(SeedCatalog::of(new AdminAccount($this->journal)), SpaceOrder::of('billing'), $this->ledger);

        $this->expectExceptionObject(new \InvalidArgumentException('Space "accounts" has seeders but is not in the seed order (billing); add it.'));

        $seeds->run(new StringList());
    }

    public function testSpaceManifestsOrderTheSpaces(): void
    {
        // In the fixtures accounts depends on billing, so billing seeds first.
        $seeds = new Seeds(
            SeedCatalog::of(new AdminAccount($this->journal), new ReferencePlans($this->journal)),
            SpaceOrder::fromSpaces(self::spaces(new StringList())),
            $this->ledger,
        );

        $seeds->run(new StringList());

        self::assertSame(['billing.reference-plans', 'accounts.admin'], $this->journal->entries()->toArray());
    }

    public function testADisabledSpaceIsNotSeeded(): void
    {
        $seeds = new Seeds(
            SeedCatalog::of(new AdminAccount($this->journal), new ReferencePlans($this->journal)),
            SpaceOrder::fromSpaces(self::spaces(new StringList('accounts'))),
            $this->ledger,
        );

        self::assertSame(['billing.reference-plans'], $seeds->run(new StringList())->ran->toArray());
    }

    public function testASeederOutsideEverySpaceManifestFails(): void
    {
        $seeds = new Seeds(SeedCatalog::of(new AdminAccount($this->journal)), SpaceOrder::fromSpaces(SpaceRegistry::discover(dirname(__DIR__) . '/Fixture/Spaces/Billing', 'Icphp\\Infrastructure\\Tests\\Fixture\\Spaces\\Billing')), $this->ledger);

        $this->expectExceptionObject(new \InvalidArgumentException('Space "accounts" has seeders but no space manifest.'));

        $seeds->run(new StringList());
    }

    public function testTheCatalogRejectsDuplicates(): void
    {
        $this->expectExceptionMessageMatches('/share the id "accounts\.admin"/');

        SeedCatalog::of(new AdminAccount($this->journal), new AdminAccount($this->journal));
    }

    public function testTheCatalogRejectsUnmarkedSeeders(): void
    {
        $this->expectExceptionObject(new \InvalidArgumentException(Unmarked::class . ' implements Seeder but has no #[Seed] attribute.'));
        SeedCatalog::of(new Unmarked());
    }

    public function testSeedNamesAndOrderAreValidated(): void
    {
        self::assertSame('billing.sample-data', new Seed('billing', 'sample-data')->id());
        self::assertFalse(Seed::isName('Sample'));
        $this->expectExceptionMessageMatches('/context "Sample"/');

        new Seed('billing', 'x', 'Sample');
    }

    public function testTheSeedOrderRejectsRepeats(): void
    {
        $this->expectExceptionObject(new \InvalidArgumentException('Space "billing" is listed twice in the seed order.'));
        SpaceOrder::of('billing', 'billing');
    }

    private static function spaces(StringList $disabled): SpaceRegistry
    {
        return SpaceRegistry::discover(dirname(__DIR__) . '/Fixture/Spaces', 'Icphp\\Infrastructure\\Tests\\Fixture\\Spaces', $disabled);
    }
}
