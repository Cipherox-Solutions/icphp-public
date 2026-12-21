<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Fixture;

use Icphp\Infrastructure\Integrations\Env;
use Icphp\Infrastructure\Integrations\Integration;

final readonly class MailIntegration extends Integration
{
    public function __construct(Env $env)
    {
        parent::__construct('mail', 'MAIL_', MailSettings::class, $env);
    }

    public function settings(): MailSettings
    {
        $settings = $this->configured();
        if (!$settings instanceof MailSettings) {
            throw new \LogicException('The mail settings are not MailSettings.');
        }

        return $settings;
    }

    public function send(string $to): string
    {
        return sprintf('sent to %s via %s', $to, $this->settings()->host);
    }
}
