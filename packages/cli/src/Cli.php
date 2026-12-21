<?php

declare(strict_types=1);

namespace Icphp\Cli;

use Icphp\Actions\ActionDefinition;
use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Caller;
use Icphp\Actions\Pipeline;
use Icphp\Actions\Surface;
use Symfony\Component\Console\Application;

/**
 * The CLI surface: each action exposed to Cli::class becomes the command "<space>:<action>".
 * Commands run as one Caller (whoever runs bin/console), given here.
 */
final readonly class Cli implements Surface
{
    public function __construct(private ActionRegistry $registry, private Pipeline $pipeline, private Caller $caller)
    {
    }

    #[\Override]
    public static function id(): string
    {
        return 'cli';
    }

    public function addTo(Application $application): void
    {
        foreach ($this->registry->exposedTo(self::class) as $action) {
            $application->addCommand($this->command($action));
        }
        $application->addCommand(new PermissionsCommand($this->registry));
    }

    public function command(ActionDefinition $action): ActionCommand
    {
        return new ActionCommand($action, $this->pipeline, $this->caller);
    }
}
