<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\Outcome;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

/** The action returned an error envelope: final, so Messenger never retries it. */
final class JobFailed extends UnrecoverableMessageHandlingException
{
    public function __construct(public readonly string $action, public readonly Outcome $outcome)
    {
        parent::__construct(sprintf('Job %s failed: %s', $action, $outcome->toJson()));
    }
}
