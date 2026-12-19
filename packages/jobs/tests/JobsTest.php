<?php

declare(strict_types=1);

namespace Icphp\Jobs\Tests;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\AutowireContainer;
use Icphp\Actions\GrantedCaller;
use Icphp\Actions\Pipeline;
use Icphp\Actions\Tests\Fixture\Billing\RefundPayment;
use Icphp\Actions\Tests\Fixture\Billing\Unexposed;
use Icphp\Core\StringList;
use Icphp\Jobs\JobMessage;
use Icphp\Jobs\Jobs;
use Icphp\Jobs\QueueTransports;
use Icphp\Jobs\Tests\Fixture\Reports\BuildReport;
use Icphp\Jobs\Tests\Fixture\Reports\FlakyImport;
use Icphp\Jobs\Tests\Fixture\Reports\Ledger;
use Icphp\Jobs\Tests\Fixture\Reports\NightlyCleanup;
use Icphp\Jobs\Tests\Fixture\Reports\SlowExport;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;
use Symfony\Component\Messenger\Stamp\TransportNamesStamp;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Messenger\Transport\Serialization\PhpSerializer;
use Symfony\Component\Messenger\Transport\TransportInterface;

final class JobsTest extends TestCase
{
    private Ledger $ledger;
    private MemoryLogger $logger;
    private MockClock $clock;
    private Jobs $jobs;

    #[\Override]
    protected function setUp(): void
    {
        $this->ledger = new Ledger();
        $this->logger = new MemoryLogger();
        $this->clock = new MockClock('2026-01-01 00:00:00');
        $registry = ActionRegistry::fromClasses(new StringList(
            RefundPayment::class,
            Unexposed::class,
            BuildReport::class,
            FlakyImport::class,
            SlowExport::class,
            NightlyCleanup::class,
        ));
        $pipeline = new Pipeline(new AutowireContainer()->with(Ledger::class, $this->ledger));
        $memory = new class () implements QueueTransports {
            #[\Override]
            public function forQueue(string $queue): TransportInterface
            {
                return new InMemoryTransport(new PhpSerializer());
            }
        };
        $this->jobs = new Jobs($registry, $pipeline, $memory, $this->logger, $this->clock);
    }

    public function testQueuesComeFromQueueAttributes(): void
    {
        self::assertSame(['default', 'reports'], $this->jobs->queues()->toArray());
    }

    public function testDispatchRefusesBeforeQueueing(): void
    {
        $job = $this->jobs->job();

        self::assertSame(403, $job->dispatch('billing.refund-payment', ['paymentId' => 1, 'amountCents' => 10], GrantedCaller::of('u'))->status);
        self::assertSame(401, $job->dispatch('billing.refund-payment', ['paymentId' => 1, 'amountCents' => 10], GrantedCaller::anonymous())->status);
        $invalid = $job->dispatch('billing.refund-payment', ['paymentId' => 1], GrantedCaller::of('u', 'billing.refund'));
        self::assertSame('invalid_input', $invalid->errorCode());
        self::assertSame(404, $job->dispatch('billing.unexposed', null, GrantedCaller::of('u', '*'))->status);
        self::assertSame(404, $job->dispatch('billing.nope', null, GrantedCaller::of('u', '*'))->status);
        self::assertSame(0, $this->sentCount('default'));
    }

    public function testRunsTheJobOnItsQueueAsTheSnapshotCaller(): void
    {
        $queued = $this->jobs->job()->dispatch('reports.build-report', ['name' => 'q1'], GrantedCaller::of('ann', 'reports.build', 'billing.refund'));

        self::assertTrue($queued->isOk());
        self::assertStringContainsString('"queue":"reports"', $queued->toJson());
        self::assertSame(1, $this->sentCount('reports'));
        $message = $this->sent('reports', 0)->getMessage();
        self::assertInstanceOf(JobMessage::class, $message);
        self::assertSame(['reports.build'], $message->permissions->toArray());
        self::assertSame('ann', $message->callerId);
        self::assertSame(['reports'], $this->sent('reports', 0)->last(TransportNamesStamp::class)?->getTransportNames());

        $this->work('reports');
        self::assertSame(['built:q1'], $this->ledger->entries()->toArray());
        self::assertStringContainsString('"value":"q1"', $this->logger->find('Job reports.build-report done'));
    }

    public function testAnErrorOutcomeIsFinal(): void
    {
        $this->jobs->job()->dispatch('billing.refund-payment', ['paymentId' => 2, 'amountCents' => 99999], GrantedCaller::of('u', 'billing.refund'));

        $this->work('default');
        $failed = $this->logger->find('Job billing.refund-payment failed');
        self::assertStringContainsString('"status":409', $failed);
        self::assertStringContainsString('"code":"exceeds_payment"', $failed);
        self::assertSame(1, $this->sentCount('default'));
    }

    public function testRetriesAsTheRetryAttributeSays(): void
    {
        $this->jobs->job()->dispatch('reports.flaky-import', null, GrantedCaller::of('u', 'reports.import'));

        $this->work('default');
        self::assertSame(3, $this->ledger->count('import'));
        self::assertStringContainsString('will retry', $this->logger->find('Job reports.flaky-import threw'));
        self::assertNotSame('', $this->logger->find('Job reports.flaky-import done'));
        self::assertSame(3, $this->sentCount('default'));
        self::assertSame(2, RedeliveryStamp::getRetryCountFromEnvelope($this->sent('default', 2)));
    }

    public function testTimeoutStopsTheJob(): void
    {
        $this->jobs->job()->dispatch('reports.slow-export', null, GrantedCaller::of('u', 'reports.export'));
        $started = microtime(true);

        $this->work('default');
        self::assertLessThan(3.0, microtime(true) - $started);
        $threw = $this->logger->find('Job reports.slow-export threw');
        self::assertStringContainsString('JobTimedOut', $threw);
        self::assertStringContainsString('not retried', $threw);
    }

    public function testScheduleQueuesTheJobAsTheScheduler(): void
    {
        iterator_to_array($this->jobs->transport(Jobs::SCHEDULER)->get(), false);
        $this->clock->modify('+1 day');

        $this->work(Jobs::SCHEDULER);
        self::assertSame(1, $this->sentCount('default'));
        $message = $this->sent('default', 0)->getMessage();
        self::assertInstanceOf(JobMessage::class, $message);
        self::assertSame('schedule', $message->callerId);
        self::assertSame(['reports.cleanup'], $message->permissions->toArray());

        $this->work('default');
        self::assertSame(['cleanup'], $this->ledger->entries()->toArray());
    }

    public function testTheMessageSurvivesSerialization(): void
    {
        $serializer = new PhpSerializer();
        $envelope = new Envelope(new JobMessage('reports.build-report', '{"name":"q1"}', 'ann', new StringList('reports.build')), [new RedeliveryStamp(1)]);

        $decoded = $serializer->decode($serializer->encode($envelope));
        self::assertEquals($envelope->getMessage(), $decoded->getMessage());
        self::assertSame(1, RedeliveryStamp::getRetryCountFromEnvelope($decoded));
    }

    public function testWorkCommandIsNamed(): void
    {
        self::assertSame('jobs:work', $this->jobs->workCommand()->getName());
    }

    public function testDispatchCommandQueuesAsItsCaller(): void
    {
        $granted = new CommandTester($this->jobs->dispatchCommand(GrantedCaller::of('ops', 'reports.build')));
        self::assertSame(0, $granted->execute(['action' => 'reports.build-report', '--input' => '{"name":"q2"}']));
        self::assertStringContainsString('"queue": "reports"', $granted->getDisplay());

        $refused = new CommandTester($this->jobs->dispatchCommand(GrantedCaller::of('ops')));
        self::assertSame(1, $refused->execute(['action' => 'reports.build-report', '--input' => '{"name":"q2"}']));
        self::assertStringContainsString('"status": 403', $refused->getDisplay());
        self::assertSame(1, $refused->execute(['action' => 'reports.build-report', '--input' => '{']));
        self::assertStringContainsString('malformed_request', $refused->getDisplay());
        self::assertSame(1, $this->sentCount('reports'));
    }

    private function work(string $queue): void
    {
        $stop = static function (WorkerRunningEvent $event): void {
            if ($event->isWorkerIdle()) {
                $event->getWorker()->stop();
            }
        };
        $this->jobs->events()->addListener(WorkerRunningEvent::class, $stop);
        try {
            $this->jobs->worker($queue)->run(['sleep' => 0]);
        } finally {
            $this->jobs->events()->removeListener(WorkerRunningEvent::class, $stop);
        }
    }

    /** Envelopes sent to the queue count retries too. */
    private function sentCount(string $queue): int
    {
        return count($this->memory($queue)->getSent());
    }

    private function sent(string $queue, int $index): Envelope
    {
        $envelope = array_values($this->memory($queue)->getSent())[$index] ?? null;
        self::assertNotNull($envelope, sprintf('Nothing sent to %s at %d.', $queue, $index));

        return $envelope;
    }

    private function memory(string $queue): InMemoryTransport
    {
        $transport = $this->jobs->transport($queue);
        self::assertInstanceOf(InMemoryTransport::class, $transport);

        return $transport;
    }
}
