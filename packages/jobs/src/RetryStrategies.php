<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\ServiceNotFound;
use Icphp\Core\StringList;
use Psr\Container\ContainerInterface;

/** One RetryStrategy for every job queue; the scheduler's ticks are never retried. */
final readonly class RetryStrategies implements ContainerInterface
{
    public function __construct(private StringList $queues, private RetryStrategy $strategy)
    {
    }

    #[\Override]
    public function get(string $id): RetryStrategy
    {
        if (!$this->has($id)) {
            throw new ServiceNotFound(sprintf('No retry strategy for "%s".', $id));
        }

        return $this->strategy;
    }

    #[\Override]
    public function has(string $id): bool
    {
        return $this->queues->contains($id);
    }
}
