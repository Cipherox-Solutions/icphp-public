<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds;

use Icphp\Core\StringList;

/** What one `seed` run did: the ids it ran and the ids it skipped because they ran before. */
final readonly class SeedReport
{
    public function __construct(public StringList $ran, public StringList $skipped) {}
}
