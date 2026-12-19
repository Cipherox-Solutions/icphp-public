<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

/** A place where code names a class. */
final readonly class Reference
{
    public function __construct(public string $className, public string $file, public int $line)
    {
    }
}
