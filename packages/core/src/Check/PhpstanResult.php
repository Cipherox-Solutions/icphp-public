<?php

declare(strict_types=1);

namespace Icphp\Core\Check;

use Icphp\Core\StringList;

/** What PHPStan reported: errors tied to a file and line, and general errors that are not. */
final readonly class PhpstanResult
{
    public function __construct(public PhpstanFindingList $findings, public StringList $general)
    {
    }
}
