<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Integrations;

/** A settings object when the env holds valid settings, else null and why. */
final readonly class ParsedSettings
{
    public function __construct(public IntegrationStatus $status, public ?object $settings) {}
}
