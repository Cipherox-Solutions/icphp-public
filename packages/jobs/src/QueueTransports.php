<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Symfony\Component\Messenger\Transport\TransportInterface;

/** Builds the Messenger transport for one queue name. */
interface QueueTransports
{
    public function forQueue(string $queue): TransportInterface;
}
