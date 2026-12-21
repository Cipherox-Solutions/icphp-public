<?php

declare(strict_types=1);

namespace Icphp\Mcp;

enum DevTool: string
{
    case Actions = 'actions_list';
    case Permissions = 'permissions_list';
    case Spaces = 'spaces_list';
    case Check = 'check';

    public function description(): string
    {
        return match ($this) {
            self::Actions => 'Every action: id, space, description, permission, public, reads, surfaces and input fields.',
            self::Permissions => 'Every permission with the actions that need it, and the public actions.',
            self::Spaces => 'Enabled spaces in dependency order, with the spaces each depends on and its actions.',
            self::Check => 'Run the project check: stale generated types and PHPStan max with the icphp rules. Returns {ok, count, diagnostics[{rule, source, file, line, message, hint}], errors}. Must be ok before work is done.',
        };
    }
}
