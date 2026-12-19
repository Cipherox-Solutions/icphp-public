<?php

declare(strict_types=1);

namespace Icphp\Actions\Effect;

/** A step the client runs after the action: the server decides what happens next. */
interface Effect extends \JsonSerializable
{
    /** "redirect", "toast", "reload" or "emit". */
    public function type(): string;
}
