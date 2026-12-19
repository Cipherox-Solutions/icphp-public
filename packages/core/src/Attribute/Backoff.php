<?php

declare(strict_types=1);

namespace Icphp\Core\Attribute;

enum Backoff: string
{
    case Fixed = 'fixed';
    case Linear = 'linear';
    case Exponential = 'exponential';

    public function delaySeconds(int $attempt, int $baseSeconds): int
    {
        if ($attempt < 1) {
            throw new \InvalidArgumentException(sprintf('Retry attempt must be 1 or more, got %d.', $attempt));
        }

        return match ($this) {
            self::Fixed => $baseSeconds,
            self::Linear => $baseSeconds * $attempt,
            self::Exponential => $baseSeconds * 2 ** ($attempt - 1),
        };
    }
}
