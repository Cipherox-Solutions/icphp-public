<?php

declare(strict_types=1);

namespace Icphp\RunFile\Target;

use Icphp\Actions\ActionDefinitionList;
use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Caller;
use Icphp\Actions\Outcome;
use Icphp\Actions\Pipeline;
use Icphp\Cli\Cli;
use Icphp\RunFile\Step;

/** Runs steps in this process through the Pipeline, as the console's caller: the actions exposed to the CLI. */
final readonly class LocalTarget implements Target
{
    public function __construct(private ActionRegistry $registry, private Pipeline $pipeline, private Caller $caller)
    {
    }

    #[\Override]
    public function actions(): ActionDefinitionList
    {
        return $this->registry->exposedTo(Cli::class);
    }

    #[\Override]
    public function refusal(Step $step): ?Outcome
    {
        $call = $this->pipeline->prepare($step->action, $step->input, $this->caller);

        return $call->isRefused() ? $call->refusal() : null;
    }

    #[\Override]
    public function run(Step $step): Outcome
    {
        return $this->pipeline->run($step->action, $step->input, $this->caller);
    }

    #[\Override]
    public function plan(Step $step): ?Outcome
    {
        if (!$step->action->plans) {
            return null;
        }

        return $this->pipeline->plan($this->pipeline->prepare($step->action, $step->input, $this->caller));
    }
}
