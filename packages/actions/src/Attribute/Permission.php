<?php

declare(strict_types=1);

namespace Icphp\Actions\Attribute;

/** The permission a caller needs to run the action, for example "billing.refund". */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Permission
{
    public function __construct(public string $name)
    {
        if (preg_match('/^[a-z][a-z0-9-]*(\.[a-z][a-z0-9_-]*)+$/', $name) !== 1) {
            throw new \InvalidArgumentException(sprintf('#[Permission] "%s" must be dotted lowercase, for example "billing.refund".', $name));
        }
    }
}
