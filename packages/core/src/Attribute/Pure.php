<?php

declare(strict_types=1);

namespace Icphp\Core\Attribute;

/**
 * No side effects: the function or method only computes its return value from its arguments and the
 * object's state. It may call only code PHPStan knows is pure or that carries #[Pure] itself.
 * Checked by icphp.impure.
 */
#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::TARGET_FUNCTION)]
final readonly class Pure
{
}
