<?php

declare(strict_types=1);

namespace Icphp\Mcp;

/** The text one dev tool answered with, and whether it counts as a failure. */
final readonly class DevToolResult
{
    public function __construct(public string $text, public bool $isError)
    {
    }
}
