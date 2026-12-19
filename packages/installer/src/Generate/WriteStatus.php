<?php

declare(strict_types=1);

namespace Icphp\Installer\Generate;

enum WriteStatus: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Unchanged = 'unchanged';
    /** A seed file already exists and was left alone. */
    case Kept = 'kept';
    /** A generated file was hand-edited; the new version sits beside it as `<file>.icphp-new`. */
    case Conflict = 'conflict';
}
