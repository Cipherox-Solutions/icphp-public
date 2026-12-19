<?php

declare(strict_types=1);

namespace Icphp\Actions\Attribute;

/** Groups an action with related ones; the name prefixes its routes, commands, tools and permissions. */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Space
{
    public const string PATTERN = '[a-z][a-z0-9]*(-[a-z0-9]+)*';

    public function __construct(public string $name)
    {
        if (preg_match('/^' . self::PATTERN . '$/', $name) !== 1) {
            throw new \InvalidArgumentException(sprintf('#[Space] name "%s" must be lowercase kebab-case, for example "billing" or "order-history".', $name));
        }
    }
}
