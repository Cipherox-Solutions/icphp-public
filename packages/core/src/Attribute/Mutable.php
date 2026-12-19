<?php

declare(strict_types=1);

namespace Icphp\Core\Attribute;

/** A DTO or value object that may change after construction: it is never made readonly. */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Mutable
{
}
