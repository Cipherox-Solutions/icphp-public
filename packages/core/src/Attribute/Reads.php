<?php

declare(strict_types=1);

namespace Icphp\Core\Attribute;

/** No side effects: a query rather than a mutation, GET rather than POST, safe to retry. */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
final readonly class Reads
{
}
