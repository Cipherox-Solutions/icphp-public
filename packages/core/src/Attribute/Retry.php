<?php

declare(strict_types=1);

namespace Icphp\Core\Attribute;

/** Retry policy for a job; a job without it is never retried. */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Retry
{
    public function __construct(
        public int $times,
        public Backoff $backoff = Backoff::Exponential,
        public int $delaySeconds = 1,
    ) {
        if ($times < 1) {
            throw new \InvalidArgumentException(sprintf('#[Retry] times must be 1 or more, got %d.', $times));
        }
        if ($delaySeconds < 0) {
            throw new \InvalidArgumentException(sprintf('#[Retry] delaySeconds must be 0 or more, got %d.', $delaySeconds));
        }
    }

    public function delayBeforeAttempt(int $attempt): int
    {
        return $this->backoff->delaySeconds($attempt, $this->delaySeconds);
    }
}
