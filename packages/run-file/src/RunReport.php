<?php

declare(strict_types=1);

namespace Icphp\RunFile;

/** Every step's report, in file order. */
final readonly class RunReport
{
    public function __construct(public StepReportList $steps)
    {
    }

    public function isOk(): bool
    {
        foreach ($this->steps as $report) {
            if (!$report->status->isOk()) {
                return false;
            }
        }

        return true;
    }
}
