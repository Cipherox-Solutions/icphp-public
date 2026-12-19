<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

enum Module: string
{
    case Formatter = 'formatter';
    case Tests = 'tests';
    case Validation = 'validation';
    case Runtime = 'runtime';
    case Async = 'async';
    case Database = 'database';
    case Jobs = 'jobs';
    case Docker = 'docker';
    case AppCli = 'app-cli';
    case Actions = 'actions';
    case Mcp = 'mcp';
    case Ui = 'ui';

    public static function parse(string $value): self
    {
        return self::tryFrom($value)
            ?? throw new \InvalidArgumentException(sprintf(
                'Unknown module "%s". Use one of: %s.',
                $value,
                implode(', ', array_map(static fn (self $module): string => $module->value, self::cases())),
            ));
    }

    /** True when the module has more than one implementation to choose from. */
    public function hasChoice(): bool
    {
        return match ($this) {
            self::Tests, self::Runtime, self::Database, self::Jobs => true,
            default => false,
        };
    }
}
