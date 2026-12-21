<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Integrations;

enum IntegrationState: string
{
    /** Every setting is present and valid. */
    case Configured = 'configured';
    /** No setting is present: the integration is off. */
    case Missing = 'missing';
    /** Some settings are present but incomplete or invalid: a deploy mistake. */
    case Invalid = 'invalid';
}
