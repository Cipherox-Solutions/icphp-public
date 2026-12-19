<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

enum Kit: string
{
    case Light = 'light';
    case Standard = 'standard';
    case Full = 'full';
    case Custom = 'custom';

    public function description(): string
    {
        return match ($this) {
            self::Light => 'rules only: PHPStan preset, coding standard, Rector, Result and collections',
            self::Standard => 'light + Pint, Pest, Valinor, app CLI, Docker',
            self::Full => 'standard + FrankenPHP worker, Doctrine, Redis jobs, AMPHP, actions on HTTP, CLI, MCP and jobs',
            self::Custom => 'the rules, plus exactly the modules you pick',
        };
    }

    /** Parses user input, failing with the list of valid kits. */
    public static function parse(string $value): self
    {
        return self::tryFrom($value)
            ?? throw new \InvalidArgumentException(sprintf(
                'Unknown kit "%s". Use one of: %s.',
                $value,
                implode(', ', array_map(static fn (self $kit): string => $kit->value, self::cases())),
            ));
    }
}
