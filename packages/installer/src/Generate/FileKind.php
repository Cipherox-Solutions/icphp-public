<?php

declare(strict_types=1);

namespace Icphp\Installer\Generate;

enum FileKind
{
    /** Wiring the installer owns: rewritten by `icphp add` unless hand-edited. */
    case Managed;

    /** Starting code the project owns: written once, never touched again. */
    case Seed;

    /** Composer manifest: new packages are added, nothing else changes. */
    case Merged;
}
