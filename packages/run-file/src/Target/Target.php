<?php

declare(strict_types=1);

namespace Icphp\RunFile\Target;

use Icphp\Actions\ActionDefinitionList;
use Icphp\Actions\Outcome;
use Icphp\Core\Attribute\Throws;
use Icphp\RunFile\Step;

/** Where a run file's steps go: this process (the CLI's path) or a running app (the REST surface). */
interface Target
{
    /** The actions a file may name here. */
    public function actions(): ActionDefinitionList;

    /** Why the step would be refused (permission or input), checked for every step before any runs; null when it is fine. */
    public function refusal(Step $step): ?Outcome;

    #[Throws(TargetFailed::class)]
    public function run(Step $step): Outcome;

    /** A dry run's outcome for the step; null when the target can only check it. */
    public function plan(Step $step): ?Outcome;
}
