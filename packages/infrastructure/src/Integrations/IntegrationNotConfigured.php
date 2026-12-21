<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Integrations;

/** An integration was used while its settings are missing or invalid: fix the environment. */
final class IntegrationNotConfigured extends \LogicException
{
    public static function of(string $name, IntegrationStatus $status): self
    {
        $problems = implode('; ', $status->problems->toArray());
        if ($problems === '') {
            $problems = 'no settings are set';
        }

        return new self(sprintf('The "%s" integration is %s: %s.', $name, $status->state->value, $problems));
    }
}
