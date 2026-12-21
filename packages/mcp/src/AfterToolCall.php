<?php

declare(strict_types=1);

namespace Icphp\Mcp;

/** Runs after every tool call, even a failed one, so a long-lived server can clear what the call loaded. */
interface AfterToolCall
{
    public function afterToolCall(): void;
}
