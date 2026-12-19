<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Caller;
use Icphp\Actions\GrantedCaller;
use Icphp\Actions\Outcome;

/** Queues a scheduled action as the "scheduler" caller, granted only that action's own permission. */
final readonly class ScheduledJobHandler
{
    public function __construct(private ActionRegistry $registry, private Job $job)
    {
    }

    public function __invoke(ScheduledJob $tick): Outcome
    {
        $outcome = $this->job->dispatch($tick->action, null, self::caller($this->registry, $tick->action));
        if (!$outcome->isOk()) {
            throw new JobFailed($tick->action, $outcome);
        }

        return $outcome;
    }

    public static function caller(ActionRegistry $registry, string $action): Caller
    {
        $permission = $registry->get($action)->permission;

        return $permission === null ? GrantedCaller::of(Jobs::SCHEDULER) : GrantedCaller::of(Jobs::SCHEDULER, $permission);
    }
}
