<?php

declare(strict_types=1);

namespace Icphp\Actions;

/** Who runs an action. Each surface gets one from the app (session, token, CLI user) and the Pipeline checks it. */
interface Caller
{
    /** Stable id of the user, service or system; empty for an anonymous caller. */
    public function id(): string;

    public function isAuthenticated(): bool;

    public function can(string $permission): bool;
}
