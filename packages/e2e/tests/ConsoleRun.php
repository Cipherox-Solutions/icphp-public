<?php

declare(strict_types=1);

namespace App\Tests;

final readonly class ConsoleRun
{
    public function __construct(public int $exitCode, public string $output)
    {
    }
}
