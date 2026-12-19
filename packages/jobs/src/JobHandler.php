<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Input;
use Icphp\Actions\Outcome;
use Icphp\Actions\Pipeline;

/** Runs a queued action through the pipeline; a refused or failed outcome is final and never retried. */
final readonly class JobHandler
{
    public function __construct(private ActionRegistry $registry, private Pipeline $pipeline)
    {
    }

    public function __invoke(JobMessage $message): Outcome
    {
        try {
            $input = $message->input === '' ? Input::none() : Input::fromJson($message->input);
        } catch (\JsonException $error) {
            throw new \LogicException(sprintf('Job %s carries corrupt input JSON: %s', $message->action, $error->getMessage()), 0, $error);
        }
        $outcome = $this->pipeline->run($this->registry->get($message->action), $input, $message->caller());
        if (!$outcome->isOk()) {
            throw new JobFailed($message->action, $outcome);
        }

        return $outcome;
    }
}
