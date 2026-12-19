<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\ActionRegistry;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Retry\RetryStrategyInterface;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;

/** Retries a job only as its action's #[Retry] says; a job without it is never retried. */
final readonly class RetryStrategy implements RetryStrategyInterface
{
    public function __construct(private ActionRegistry $registry)
    {
    }

    #[\Override]
    public function isRetryable(Envelope $message, ?\Throwable $throwable = null): bool
    {
        $retry = $this->policy($message)?->retry;

        return $retry !== null && RedeliveryStamp::getRetryCountFromEnvelope($message) < $retry->times;
    }

    #[\Override]
    public function getWaitingTime(Envelope $message, ?\Throwable $throwable = null): int
    {
        $retry = $this->policy($message)?->retry;
        if ($retry === null) {
            throw new \LogicException('getWaitingTime() called for a job that is not retryable.');
        }

        return $retry->delayBeforeAttempt(RedeliveryStamp::getRetryCountFromEnvelope($message) + 1) * 1000;
    }

    private function policy(Envelope $envelope): ?JobPolicy
    {
        $message = $envelope->getMessage();

        return $message instanceof JobMessage ? JobPolicy::of($this->registry->get($message->action)) : null;
    }
}
