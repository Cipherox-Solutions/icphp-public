<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Fixture;

use Icphp\Infrastructure\Integrations\Env;
use Icphp\Infrastructure\Integrations\Integration;

final readonly class PaymentsIntegration extends Integration
{
    public function __construct(Env $env)
    {
        parent::__construct('payments', 'PAYMENTS_', MailSettings::class, $env);
    }
}
