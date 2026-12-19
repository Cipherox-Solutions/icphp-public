<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\ActionRegistry;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;

/** Stops a job that runs past its #[Timeout] with SIGALRM, so one stuck job cannot hold a worker. */
final readonly class TimeoutMiddleware implements MiddlewareInterface
{
    public function __construct(private ActionRegistry $registry)
    {
    }

    #[\Override]
    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $message = $envelope->getMessage();
        $timeout = $message instanceof JobMessage ? JobPolicy::of($this->registry->get($message->action))->timeout : null;
        if ($timeout === null || !$message instanceof JobMessage) {
            return $stack->next()->handle($envelope, $stack);
        }
        $seconds = $timeout->totalSeconds();
        $previous = pcntl_signal_get_handler(\SIGALRM);
        $async = pcntl_async_signals(true);
        pcntl_signal(\SIGALRM, static function () use ($message, $seconds): never {
            throw new JobTimedOut(sprintf('Job %s ran past its %d second timeout.', $message->action, $seconds));
        });
        pcntl_alarm($seconds);
        try {
            return $stack->next()->handle($envelope, $stack);
        } finally {
            pcntl_alarm(0);
            pcntl_signal(\SIGALRM, $previous);
            pcntl_async_signals($async);
        }
    }
}
