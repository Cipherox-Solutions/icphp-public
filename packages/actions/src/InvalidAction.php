<?php

declare(strict_types=1);

namespace Icphp\Actions;

/** An action class breaks the rules for actions. A bug in the app, found when the registry is built. */
final class InvalidAction extends \LogicException
{
    public static function because(string $class, string $problem): self
    {
        return new self(sprintf('Action %s: %s', $class, $problem));
    }
}
