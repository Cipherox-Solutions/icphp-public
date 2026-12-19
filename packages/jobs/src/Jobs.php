<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Caller;
use Icphp\Actions\Pipeline;
use Icphp\Core\StringList;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Messenger\Command\ConsumeMessagesCommand;
use Symfony\Component\Messenger\EventListener\SendFailedMessageForRetryListener;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;
use Symfony\Component\Messenger\Middleware\SendMessageMiddleware;
use Symfony\Component\Messenger\RoutableMessageBus;
use Symfony\Component\Messenger\Transport\Sender\SendersLocator;
use Symfony\Component\Messenger\Transport\TransportInterface;
use Symfony\Component\Messenger\Worker;
use Symfony\Component\Scheduler\Generator\MessageGenerator;
use Symfony\Component\Scheduler\Messenger\SchedulerTransport;

/**
 * Wires Messenger for the jobs surface: one transport per #[Queue] plus "default", the scheduler as the
 * "schedule" receiver, retries from #[Retry], timeouts from #[Timeout] and an outcome log.
 */
final readonly class Jobs
{
    public const string SCHEDULER = 'schedule';

    private StringList $queues;
    private Transports $transports;
    private Job $job;
    private MessageBusInterface $bus;
    private EventDispatcher $events;

    public function __construct(
        ActionRegistry $registry,
        Pipeline $pipeline,
        QueueTransports $transports,
        private LoggerInterface $logger = new NullLogger(),
        ClockInterface $clock = new NativeClock(),
    ) {
        $queues = new StringList(JobPolicy::DEFAULT_QUEUE);
        foreach ($registry->exposedTo(Job::class) as $action) {
            $queue = JobPolicy::of($action)->queue;
            if (!$queues->contains($queue)) {
                $queues = $queues->with($queue);
            }
        }
        $senders = new TransportMap();
        foreach ($queues as $queue) {
            $senders = $senders->with($queue, $transports->forQueue($queue));
        }
        $this->queues = $queues;
        $this->job = new Job($registry, $pipeline, new MessageBus([
            new SendMessageMiddleware(new SendersLocator([], new Transports($senders)), allowNoSenders: false),
        ]));
        $scheduler = new SchedulerTransport(new MessageGenerator(new JobSchedule($registry, $pipeline), 'icphp', $clock));
        $this->transports = new Transports($senders->with(self::SCHEDULER, $scheduler));
        $this->events = new EventDispatcher();
        $this->events->addSubscriber(new SendFailedMessageForRetryListener(
            $this->transports,
            new RetryStrategies($queues, new RetryStrategy($registry)),
            $logger,
            $this->events,
        ));
        $this->events->addSubscriber(new ReportOutcomes($logger));
        $this->bus = new MessageBus([
            new TimeoutMiddleware($registry),
            new HandleMessageMiddleware(new HandlersLocator([
                JobMessage::class => [new JobHandler($registry, $pipeline)],
                ScheduledJob::class => [new ScheduledJobHandler($registry, $this->job)],
            ])),
        ]);
    }

    /** The surface apps dispatch jobs through. */
    public function job(): Job
    {
        return $this->job;
    }

    /** Every job queue; "schedule" is not one. */
    public function queues(): StringList
    {
        return $this->queues;
    }

    public function transport(string $name): TransportInterface
    {
        return $this->transports->get($name);
    }

    /** The bus a worker hands received messages to. */
    public function bus(): MessageBusInterface
    {
        return $this->bus;
    }

    public function events(): EventDispatcher
    {
        return $this->events;
    }

    /** A worker on the named queues ("schedule" runs the scheduler). */
    public function worker(string $name, string ...$names): Worker
    {
        $receivers = [];
        foreach ([$name, ...$names] as $queue) {
            $receivers[$queue] = $this->transports->get($queue);
        }

        return new Worker($receivers, $this->bus, $this->events, $this->logger);
    }

    /** `jobs:dispatch <action> --input=<json>`, run as the given caller. */
    public function dispatchCommand(Caller $caller): Command
    {
        return new DispatchCommand($this->job, $caller);
    }

    /** `jobs:work <queues>...`: Messenger's consume command with --limit, --time-limit and friends. */
    public function workCommand(): Command
    {
        $command = new ConsumeMessagesCommand(
            new RoutableMessageBus(new NoBuses(), $this->bus),
            $this->transports,
            $this->events,
            $this->logger,
            [...$this->queues->toArray(), self::SCHEDULER],
        );
        $command->setName('jobs:work');
        $command->setDescription('Runs jobs from the named queues; "schedule" runs the scheduler.');

        return $command;
    }
}
