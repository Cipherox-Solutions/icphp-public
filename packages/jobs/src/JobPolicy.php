<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\ActionDefinition;
use Icphp\Core\Attribute\Queue;
use Icphp\Core\Attribute\Retry;
use Icphp\Core\Attribute\Schedule;
use Icphp\Core\Attribute\Timeout;
use Icphp\Core\StringList;

/** How an action runs as a job, read from core's #[Queue], #[Retry], #[Timeout] and #[Schedule]. */
final readonly class JobPolicy
{
    public const string DEFAULT_QUEUE = 'default';

    public function __construct(
        public string $queue,
        public ?Retry $retry,
        public ?Timeout $timeout,
        public StringList $schedules,
    ) {
    }

    public static function of(ActionDefinition $action): self
    {
        if (!class_exists($action->class)) {
            throw new \LogicException(sprintf('Action class %s does not exist.', $action->class));
        }
        $class = new \ReflectionClass($action->class);
        $queue = self::DEFAULT_QUEUE;
        foreach ($class->getAttributes(Queue::class) as $attribute) {
            $queue = $attribute->newInstance()->name;
        }
        if ($queue === Jobs::SCHEDULER) {
            throw new \LogicException(sprintf('%s: queue "%s" is reserved for the scheduler.', $action->class, Jobs::SCHEDULER));
        }
        $retry = null;
        foreach ($class->getAttributes(Retry::class) as $attribute) {
            $retry = $attribute->newInstance();
        }
        $timeout = null;
        foreach ($class->getAttributes(Timeout::class) as $attribute) {
            $timeout = $attribute->newInstance();
        }
        $schedules = new StringList();
        foreach ($class->getAttributes(Schedule::class) as $attribute) {
            $schedules = $schedules->with($attribute->newInstance()->cron);
        }

        return new self($queue, $retry, $timeout, $schedules);
    }
}
