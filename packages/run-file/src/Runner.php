<?php

declare(strict_types=1);

namespace Icphp\RunFile;

use Icphp\RunFile\Target\Target;
use Icphp\RunFile\Target\TargetFailed;

/**
 * Checks every step on the target before any runs (one refusal and nothing runs), then runs them in order and stops
 * at the first that is not ok. Nothing else: the target does the work, through the same path as the CLI or REST.
 */
final readonly class Runner
{
    public function __construct(private Target $target)
    {
    }

    public function run(RunFile $file): RunReport
    {
        $refused = $this->refusals($file);
        if ($refused !== null) {
            return $refused;
        }
        $reports = new StepReportList();
        $stopped = false;
        foreach ($file->steps as $step) {
            if ($stopped) {
                $reports = $reports->with(new StepReport($step, StepStatus::Skipped));
                continue;
            }
            try {
                $outcome = $this->target->run($step);
                $report = new StepReport($step, $outcome->isOk() ? StepStatus::Ran : StepStatus::Failed, $outcome);
            } catch (TargetFailed $error) {
                $report = new StepReport($step, StepStatus::Failed, null, $error->getMessage());
            }
            $reports = $reports->with($report);
            $stopped = !$report->status->isOk();
        }

        return new RunReport($reports);
    }

    /** A dry run: every step is checked, and planned where the action or target can say what it would do. */
    public function plan(RunFile $file): RunReport
    {
        $refused = $this->refusals($file);
        if ($refused !== null) {
            return $refused;
        }
        $reports = new StepReportList();
        foreach ($file->steps as $step) {
            $outcome = $this->target->plan($step);
            $status = match (true) {
                $outcome === null => StepStatus::Checked,
                $outcome->isOk() => StepStatus::Planned,
                default => StepStatus::Failed,
            };
            $reports = $reports->with(new StepReport($step, $status, $outcome));
        }

        return new RunReport($reports);
    }

    /** The report when any step is refused, every other step skipped; null when all pass. */
    private function refusals(RunFile $file): ?RunReport
    {
        $reports = new StepReportList();
        $anyRefused = false;
        foreach ($file->steps as $step) {
            $refusal = $this->target->refusal($step);
            $anyRefused = $anyRefused || $refusal !== null;
            $reports = $reports->with($refusal === null ? new StepReport($step, StepStatus::Skipped) : new StepReport($step, StepStatus::Refused, $refusal));
        }

        return $anyRefused ? new RunReport($reports) : null;
    }
}
