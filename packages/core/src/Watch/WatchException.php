<?php

declare(strict_types=1);

namespace Icphp\Core\Watch;

use Icphp\Core\IcphpException;

final class WatchException extends IcphpException
{
    public static function because(string $problem, ?\Throwable $previous = null): self
    {
        return new self($problem, 0, $previous);
    }
}
