<?php

declare(strict_types=1);

namespace Icphp\Core\Console;

use Icphp\Core\StringList;

/** Keeps the lines in memory: for tests and for callers that print elsewhere. */
final class BufferedOutput implements Output
{
    private StringList $lines;

    public function __construct()
    {
        $this->lines = new StringList();
    }

    #[\Override]
    public function line(string $text): void
    {
        $this->lines = $this->lines->with($text);
    }

    public function lines(): StringList
    {
        return $this->lines;
    }

    public function text(): string
    {
        return implode("\n", $this->lines->toArray());
    }
}
