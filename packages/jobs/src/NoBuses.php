<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\ServiceNotFound;
use Psr\Container\ContainerInterface;

/** The bus locator for Messenger's consume command: every message uses the one jobs bus. */
final readonly class NoBuses implements ContainerInterface
{
    #[\Override]
    public function get(string $id): never
    {
        throw new ServiceNotFound(sprintf('No message bus "%s"; jobs use one bus.', $id));
    }

    #[\Override]
    public function has(string $id): bool
    {
        return false;
    }
}
