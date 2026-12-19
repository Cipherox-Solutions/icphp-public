<?php

declare(strict_types=1);

namespace Icphp\Core\Attribute;

/** The queue a job runs on, so slow work never blocks fast work. */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Queue
{
    public function __construct(public string $name)
    {
        if (preg_match('/^[a-z0-9][a-z0-9_.-]*$/', $name) !== 1) {
            throw new \InvalidArgumentException(sprintf('#[Queue] name "%s" must be lowercase letters, digits, ".", "_" or "-".', $name));
        }
    }
}
