<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

/** One entry of the "types" section of icphp.php. */
final readonly class TypeOverride
{
    public function __construct(
        public ?TypeRef $value = null,
        public ?TypeRef $error = null,
        public ?TypeRef $key = null,
    ) {
    }
}
