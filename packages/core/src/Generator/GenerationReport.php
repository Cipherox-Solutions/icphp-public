<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

use Icphp\Core\StringList;

/** What a generate or check run did or would do; paths are relative to the project root. */
final readonly class GenerationReport
{
    public function __construct(
        public StringList $written,
        public StringList $deleted,
        public StringList $stale,
    ) {
    }

    public function isClean(): bool
    {
        return $this->written->isEmpty() && $this->deleted->isEmpty() && $this->stale->isEmpty();
    }

    public function summary(): string
    {
        $lines = [];
        foreach ($this->written as $path) {
            $lines[] = 'wrote   ' . $path;
        }
        foreach ($this->deleted as $path) {
            $lines[] = 'deleted ' . $path;
        }
        foreach ($this->stale as $problem) {
            $lines[] = 'stale   ' . $problem;
        }

        return $lines === [] ? 'Generated types are up to date.' : implode("\n", $lines);
    }
}
