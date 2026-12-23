<?php

declare(strict_types=1);

namespace Icphp\RunFile;

use Icphp\Actions\Outcome;

/** What happened to one step: its status, the action's envelope when there is one, the reason it never got one. */
final readonly class StepReport
{
    public function __construct(public Step $step, public StepStatus $status, public ?Outcome $outcome = null, public string $problem = '')
    {
    }
}
