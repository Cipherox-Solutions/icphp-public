<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

enum Jobs: string
{
    case None = 'none';
    case Redis = 'redis';
    case Database = 'database';

    public static function parse(string $value): self
    {
        return self::tryFrom($value)
            ?? throw new \InvalidArgumentException(sprintf('Unknown jobs transport "%s". Use redis, database or none.', $value));
    }
}
