<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan;

use PhpParser\Node;

/** Reads native type declarations from the AST. */
final readonly class TypeNodes
{
    /** Whether the declared type names one of the given lower-case identifiers, at any depth. */
    public static function mentions(Node\Identifier|Node\Name|Node\ComplexType|null $type, string ...$identifiers): bool
    {
        return match (true) {
            $type === null, $type instanceof Node\Name => false,
            $type instanceof Node\Identifier => in_array($type->toLowerString(), $identifiers, true),
            $type instanceof Node\NullableType => self::mentions($type->type, ...$identifiers),
            $type instanceof Node\UnionType, $type instanceof Node\IntersectionType => array_any(
                $type->types,
                static fn (Node\Identifier|Node\Name|Node\IntersectionType $inner): bool => self::mentions($inner, ...$identifiers),
            ),
            default => false,
        };
    }

    public static function hasNamespaceSegment(string $name, string $segment): bool
    {
        return in_array($segment, explode('\\', trim($name, '\\')), true);
    }
}
