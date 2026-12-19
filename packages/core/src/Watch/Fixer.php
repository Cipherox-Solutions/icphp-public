<?php

declare(strict_types=1);

namespace Icphp\Core\Watch;

use Icphp\Core\Attribute\Throws;

/** Applies safe automatic fixes to saved files. */
interface Fixer
{
    #[Throws(WatchException::class)]
    public function fix(string ...$files): void;
}
