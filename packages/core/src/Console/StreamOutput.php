<?php

declare(strict_types=1);

namespace Icphp\Core\Console;

final readonly class StreamOutput implements Output
{
    /** Takes an open, writable stream such as STDOUT. */
    public function __construct(private mixed $stream)
    {
        if (!is_resource($stream)) {
            throw new \InvalidArgumentException(sprintf('StreamOutput needs an open stream, got %s.', get_debug_type($stream)));
        }
    }

    #[\Override]
    public function line(string $text): void
    {
        if (!is_resource($this->stream) || fwrite($this->stream, $text . PHP_EOL) === false) {
            throw new \RuntimeException('Cannot write to the output stream.');
        }
    }
}
