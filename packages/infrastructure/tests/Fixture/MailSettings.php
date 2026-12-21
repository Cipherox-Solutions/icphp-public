<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Fixture;

final readonly class MailSettings
{
    public function __construct(public string $host, public int $port, public string $apiKey, public bool $sandbox = false) {}
}
