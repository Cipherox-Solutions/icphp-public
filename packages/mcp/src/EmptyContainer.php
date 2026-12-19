<?php

declare(strict_types=1);

namespace Icphp\Mcp;

use Icphp\Actions\ServiceNotFound;
use Psr\Container\ContainerInterface;

/** php-mcp needs a container for its own handlers; action tools never use it. */
final readonly class EmptyContainer implements ContainerInterface
{
    #[\Override]
    public function get(string $id): never
    {
        throw new ServiceNotFound(sprintf('No service "%s" in the MCP server container.', $id));
    }

    #[\Override]
    public function has(string $id): bool
    {
        return false;
    }
}
