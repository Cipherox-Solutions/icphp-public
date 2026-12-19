<?php

declare(strict_types=1);

namespace Icphp\Jobs;

/** The job ran past its #[Timeout]; it is retried only if the action has #[Retry]. */
final class JobTimedOut extends \RuntimeException
{
}
