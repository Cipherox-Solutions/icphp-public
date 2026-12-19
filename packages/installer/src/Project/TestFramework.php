<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

enum TestFramework: string
{
    case None = 'none';
    case Pest = 'pest';
    case PhpUnit = 'phpunit';

    public static function parse(string $value): self
    {
        return self::tryFrom($value)
            ?? throw new \InvalidArgumentException(sprintf('Unknown test framework "%s". Use pest, phpunit or none.', $value));
    }
}
