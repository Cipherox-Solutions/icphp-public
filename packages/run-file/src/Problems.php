<?php

declare(strict_types=1);

namespace Icphp\RunFile;

use Icphp\Core\Attribute\Mutable;
use Icphp\Core\Attribute\Throws;

/** Collects a run file's problems while it is read, so every one is reported at once. One per read; never shared. */
#[Mutable]
final class Problems
{
    private ProblemList $list;

    public function __construct()
    {
        $this->list = new ProblemList();
    }

    public function add(string $path, string $message): void
    {
        $this->list = $this->list->with(new Problem($path, $message));
    }

    #[Throws(InvalidRunFile::class)]
    public function throwIfAny(): void
    {
        if (!$this->list->isEmpty()) {
            throw new InvalidRunFile($this->list);
        }
    }
}
