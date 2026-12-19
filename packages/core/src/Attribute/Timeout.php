<?php

declare(strict_types=1);

namespace Icphp\Core\Attribute;

/** Hard time limit for a job; the worker stops a job that passes it. */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Timeout
{
    public function __construct(
        public int $hours = 0,
        public int $minutes = 0,
        public int $seconds = 0,
    ) {
        if ($hours < 0 || $minutes < 0 || $seconds < 0) {
            throw new \InvalidArgumentException('#[Timeout] parts must not be negative.');
        }
        if ($this->totalSeconds() === 0) {
            throw new \InvalidArgumentException('#[Timeout] needs a duration: hours, minutes or seconds.');
        }
    }

    public function totalSeconds(): int
    {
        return $this->hours * 3600 + $this->minutes * 60 + $this->seconds;
    }
}
