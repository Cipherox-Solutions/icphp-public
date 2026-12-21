<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Seeds;

use Icphp\Infrastructure\Seeds\Console\SeedCommand;
use Icphp\Infrastructure\Seeds\Console\SeedStatusCommand;
use Icphp\Infrastructure\Seeds\Ledger\MemorySeedLedger;
use Icphp\Infrastructure\Seeds\SeedCatalog;
use Icphp\Infrastructure\Seeds\Seeds;
use Icphp\Infrastructure\Seeds\SpaceOrder;
use Icphp\Infrastructure\Tests\Fixture\BrokenSeeder;
use Icphp\Infrastructure\Tests\Fixture\Journal;
use Icphp\Infrastructure\Tests\Fixture\ReferencePlans;
use Icphp\Infrastructure\Tests\Fixture\SamplePayments;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class SeedCommandsTest extends TestCase
{
    private Journal $journal;
    private Seeds $seeds;

    #[\Override]
    protected function setUp(): void
    {
        $this->journal = new Journal();
        $this->seeds = new Seeds(
            SeedCatalog::of(new ReferencePlans($this->journal), new SamplePayments($this->journal)),
            SpaceOrder::of('billing'),
            new MemorySeedLedger(),
        );
    }

    public function testSeedRunsBaseThenContexts(): void
    {
        $tester = new CommandTester(new SeedCommand($this->seeds));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertSame("ran billing.reference-plans\n1 ran, 0 had run before.\n", $tester->getDisplay());

        self::assertSame(Command::SUCCESS, $tester->execute(['--context' => ['sample']]));
        self::assertSame("ran billing.sample-payments\n1 ran, 1 had run before.\n", $tester->getDisplay());
    }

    public function testDryRunRunsNothing(): void
    {
        $tester = new CommandTester(new SeedCommand($this->seeds));

        self::assertSame(Command::SUCCESS, $tester->execute(['--context' => ['sample'], '--dry-run' => true]));
        self::assertSame("would run billing.reference-plans (base)\nwould run billing.sample-payments (sample)\n", $tester->getDisplay());
        self::assertSame([], $this->journal->entries()->toArray());
    }

    public function testSeedFailsOnAnUnknownContextOrAFailingSeeder(): void
    {
        $tester = new CommandTester(new SeedCommand($this->seeds));
        self::assertSame(Command::FAILURE, $tester->execute(['--context' => ['nope']]));
        self::assertStringContainsString('Unknown seed context "nope"', $tester->getDisplay());

        $broken = new Seeds(SeedCatalog::of(new BrokenSeeder()), SpaceOrder::of('billing'), new MemorySeedLedger());
        $tester = new CommandTester(new SeedCommand($broken));
        self::assertSame(Command::FAILURE, $tester->execute([]));
        self::assertStringContainsString('Seeder billing.broken failed', $tester->getDisplay());
    }

    public function testStatusListsEveryContext(): void
    {
        $this->seeds->run(new \Icphp\Core\StringList());
        $tester = new CommandTester(new SeedStatusCommand($this->seeds));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        $display = $tester->getDisplay();
        self::assertMatchesRegularExpression('/billing\.reference-plans\s*\|\s*billing\s*\|\s*base\s*\|\s*ran/', $display);
        self::assertMatchesRegularExpression('/billing\.sample-payments\s*\|\s*billing\s*\|\s*sample\s*\|\s*pending/', $display);
    }
}
