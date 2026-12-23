<?php

declare(strict_types=1);

namespace Icphp\RunFile;

/** A valid run file: its steps in order, ready to run on a Target. */
final readonly class RunFile
{
    public function __construct(public StepList $steps)
    {
    }
}
