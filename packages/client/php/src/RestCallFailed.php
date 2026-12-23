<?php

declare(strict_types=1);

namespace Icphp\Client;

/** A REST call got no envelope back: the network failed, or something other than the REST surface answered. */
final class RestCallFailed extends \RuntimeException
{
    public static function transport(string $url, \Throwable $previous): self
    {
        return new self(sprintf('Calling %s failed: %s', $url, $previous->getMessage()), 0, $previous);
    }

    public static function notAnEnvelope(string $url, int $status, \Throwable $previous): self
    {
        return new self(sprintf('%s answered %d without an icphp envelope: %s', $url, $status, $previous->getMessage()), 0, $previous);
    }
}
