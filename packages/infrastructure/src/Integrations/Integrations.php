<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Integrations;

/** Every integration of the app. Names must be unique. */
final readonly class Integrations
{
    public IntegrationList $all;

    public function __construct(Integration ...$integrations)
    {
        $names = [];
        foreach ($integrations as $integration) {
            if (in_array($integration->name, $names, true)) {
                throw new \InvalidArgumentException(sprintf('Two integrations share the name "%s".', $integration->name));
            }
            $names[] = $integration->name;
        }
        $this->all = new IntegrationList(...$integrations);
    }
}
