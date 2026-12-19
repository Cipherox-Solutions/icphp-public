<?php

declare(strict_types=1);

namespace Icphp\Actions\Attribute;

/** The status every surface reports for an error: on an error enum case, an error enum or an error DTO. */
#[\Attribute(\Attribute::TARGET_CLASS_CONSTANT | \Attribute::TARGET_CLASS)]
final readonly class Status
{
    public function __construct(public int $code)
    {
        if ($code < 400 || $code > 599) {
            throw new \InvalidArgumentException(sprintf('#[Status] must be an error status from 400 to 599, got %d.', $code));
        }
    }
}
