<?php

declare(strict_types=1);

namespace Icphp\Jobs\Tests;

use Icphp\Core\StringList;
use Psr\Log\AbstractLogger;

final class MemoryLogger extends AbstractLogger
{
    private StringList $lines;

    public function __construct()
    {
        $this->lines = new StringList();
    }

    #[\Override]
    public function log(mixed $level, string|\Stringable $message, array $context = []): void
    {
        $this->lines = $this->lines->with(sprintf('%s %s', is_string($level) ? $level : 'log', $message));
    }

    public function find(string $needle): string
    {
        foreach ($this->lines as $line) {
            if (str_contains($line, $needle)) {
                return $line;
            }
        }

        return '';
    }
}
