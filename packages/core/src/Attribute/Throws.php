<?php

declare(strict_types=1);

namespace Icphp\Core\Attribute;

use Icphp\Core\StringList;

/** Checked exceptions the method or function throws; PHPStan reads it as @throws. */
#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::TARGET_FUNCTION)]
final readonly class Throws
{
    public StringList $exceptions;

    public function __construct(string ...$exceptions)
    {
        if ($exceptions === []) {
            throw new \InvalidArgumentException('#[Throws] needs at least one exception class.');
        }
        foreach ($exceptions as $exception) {
            if (!is_a($exception, \Throwable::class, true)) {
                throw new \InvalidArgumentException(sprintf('#[Throws] expects Throwable classes, got "%s".', $exception));
            }
        }
        $this->exceptions = new StringList(...array_values($exceptions));
    }
}
