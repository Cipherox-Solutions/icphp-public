<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Integrations;

use Icphp\Core\StringList;

/** The state of an integration and what is wrong, named by env key. Never holds a setting's value. */
final readonly class IntegrationStatus
{
    public function __construct(public IntegrationState $state, public StringList $problems) {}

    public static function configured(): self
    {
        return new self(IntegrationState::Configured, new StringList());
    }

    public function isConfigured(): bool
    {
        return $this->state === IntegrationState::Configured;
    }
}
