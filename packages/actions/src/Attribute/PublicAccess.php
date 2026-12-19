<?php

declare(strict_types=1);

namespace Icphp\Actions\Attribute;

/** Anyone may run the action, signed in or not. Without it or #[Permission] every surface refuses it. */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class PublicAccess
{
}
