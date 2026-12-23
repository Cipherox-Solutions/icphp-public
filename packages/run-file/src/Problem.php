<?php

declare(strict_types=1);

namespace Icphp\RunFile;

/** One thing wrong with a run file, at a path such as "steps[1].input.amountCents". */
final readonly class Problem
{
    public function __construct(public string $path, public string $message)
    {
    }
}
