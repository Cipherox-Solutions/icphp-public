<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

enum Runtime: string
{
    case None = 'none';
    case Fpm = 'fpm';
    case Worker = 'worker';

    public static function parse(string $value): self
    {
        return self::tryFrom($value)
            ?? throw new \InvalidArgumentException(sprintf('Unknown runtime "%s". Use fpm, worker or none.', $value));
    }
}
