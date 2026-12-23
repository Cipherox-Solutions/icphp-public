<?php

declare(strict_types=1);

namespace Icphp\RunFile;

enum StepStatus: string
{
    /** The action ran and its outcome is ok. */
    case Ran = 'ran';
    /** The action ran (or could not be reached) and failed; later steps are skipped. */
    case Failed = 'failed';
    /** The check before anything ran refused it: permission or input. */
    case Refused = 'refused';
    /** Dry run: the action described what it would do. */
    case Planned = 'planned';
    /** Dry run: the step is valid; the action has no plan() to say more. */
    case Checked = 'checked';
    /** Not run, because an earlier step failed or was refused. */
    case Skipped = 'skipped';

    public function isOk(): bool
    {
        return in_array($this, [self::Ran, self::Planned, self::Checked], true);
    }
}
