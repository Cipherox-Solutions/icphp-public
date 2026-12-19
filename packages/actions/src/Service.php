<?php

declare(strict_types=1);

namespace Icphp\Actions;

/** One built service held by AutowireContainer. */
final readonly class Service
{
    public function __construct(public object $instance)
    {
    }
}
