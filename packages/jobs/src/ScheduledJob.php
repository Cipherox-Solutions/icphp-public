<?php

declare(strict_types=1);

namespace Icphp\Jobs;

/** The scheduler's tick for one #[Schedule]d action; handling it queues the job. */
final readonly class ScheduledJob
{
    public function __construct(public string $action)
    {
    }
}
