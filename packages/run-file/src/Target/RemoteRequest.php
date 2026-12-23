<?php

declare(strict_types=1);

namespace Icphp\RunFile\Target;

/** The HTTP request a remote step would send, reported by a dry run. */
final readonly class RemoteRequest
{
    public function __construct(public string $method, public string $url)
    {
    }
}
