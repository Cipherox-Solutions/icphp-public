<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\Outcome;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\Event\WorkerMessageHandledEvent;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Stamp\HandledStamp;

/** Logs every job's envelope: info when it is done, error when it failed, warning when it threw. */
final readonly class ReportOutcomes implements EventSubscriberInterface
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    #[\Override]
    public static function getSubscribedEvents(): array
    {
        return [
            WorkerMessageHandledEvent::class => 'onHandled',
            WorkerMessageFailedEvent::class => 'onFailed',
        ];
    }

    public function onHandled(WorkerMessageHandledEvent $event): void
    {
        $result = $event->getEnvelope()->last(HandledStamp::class)?->getResult();
        $json = $result instanceof Outcome ? $result->toJson() : get_debug_type($result);
        $this->logger->info(sprintf('Job %s done: %s', self::action($event->getEnvelope()->getMessage()), $json));
    }

    public function onFailed(WorkerMessageFailedEvent $event): void
    {
        $error = $event->getThrowable();
        if ($error instanceof HandlerFailedException) {
            $error = array_values($error->getWrappedExceptions())[0] ?? $error;
        }
        $action = self::action($event->getEnvelope()->getMessage());
        if ($error instanceof JobFailed) {
            $this->logger->error(sprintf('Job %s failed: %s', $action, $error->outcome->toJson()));

            return;
        }
        $this->logger->warning(sprintf(
            'Job %s threw %s: %s (%s)',
            $action,
            $error::class,
            $error->getMessage(),
            $event->willRetry() ? 'will retry' : 'not retried',
        ));
    }

    private static function action(object $message): string
    {
        return match (true) {
            $message instanceof JobMessage, $message instanceof ScheduledJob => $message->action,
            default => $message::class,
        };
    }
}
