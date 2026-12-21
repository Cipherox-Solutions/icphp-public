<?php

declare(strict_types=1);

namespace Icphp\Core\Attribute;

/**
 * Deeply immutable: every property is readonly and holds only immutable values (scalars, enums,
 * DateTimeImmutable, generated collections of immutable items, or other immutable classes).
 * On an interface, every implementing class is held to the same rule. Checked by icphp.notImmutable.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Immutable
{
}
