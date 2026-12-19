<?php

declare(strict_types=1);

namespace Icphp\Actions;

/**
 * A way to reach actions: REST, CLI, MCP, jobs, or a third party's own.
 * #[Expose] names the implementing class; the surface asks the registry for its actions and runs them through the Pipeline.
 */
interface Surface
{
    /** Short lowercase id, for example "rest"; unique across installed surfaces. */
    public static function id(): string;
}
