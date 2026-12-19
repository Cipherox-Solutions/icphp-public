<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Input;
use Icphp\Actions\Pipeline;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;

/**
 * Every #[Schedule] on an action exposed to Job::class, as a symfony/scheduler schedule. Built eagerly so a
 * scheduled action that takes required input, or is not a job, fails when the app starts.
 */
final readonly class JobSchedule implements ScheduleProviderInterface
{
    private Schedule $schedule;

    public function __construct(ActionRegistry $registry, Pipeline $pipeline)
    {
        $schedule = new Schedule();
        foreach ($registry->all() as $action) {
            $crons = JobPolicy::of($action)->schedules;
            if ($crons->count() === 0) {
                continue;
            }
            if (!$action->isExposedTo(Job::class)) {
                throw new \LogicException(sprintf('%s has #[Schedule] but is not exposed to %s.', $action->class, Job::class));
            }
            $call = $pipeline->prepare($action, Input::none(), ScheduledJobHandler::caller($registry, $action->name->id()));
            if ($call->isRefused()) {
                throw new \LogicException(sprintf('%s has #[Schedule] but cannot run without input: %s', $action->class, $call->refusal()->toJson()));
            }
            foreach ($crons as $cron) {
                $schedule->add(RecurringMessage::cron($cron, new ScheduledJob($action->name->id())));
            }
        }
        $this->schedule = $schedule;
    }

    #[\Override]
    public function getSchedule(): Schedule
    {
        return $this->schedule;
    }
}
