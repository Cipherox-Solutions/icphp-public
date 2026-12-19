<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\ServiceNotFound;
use Psr\Container\ContainerInterface;
use Symfony\Component\Messenger\Transport\TransportInterface;

/** The transports by queue name, as the PSR-11 locator Messenger's sender, receiver and retry wiring expects. */
final readonly class Transports implements ContainerInterface
{
    public function __construct(private TransportMap $transports)
    {
    }

    #[\Override]
    public function get(string $id): TransportInterface
    {
        if (!$this->transports->has($id)) {
            throw new ServiceNotFound(sprintf('No queue "%s"; known: %s.', $id, implode(', ', $this->transports->keys())));
        }

        return $this->transports->get($id);
    }

    #[\Override]
    public function has(string $id): bool
    {
        return $this->transports->has($id);
    }
}
