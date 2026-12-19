<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan\Throws;

use Icphp\Core\Attribute\Throws;
use PHPStan\Reflection\AttributeReflection;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/** Reads #[Throws(...)] the way PHPStan reads a @throws tag. */
final readonly class ThrowsAttribute
{
    public static function has(AttributeReflection ...$attributes): bool
    {
        return array_any($attributes, static fn (AttributeReflection $attribute): bool => $attribute->getName() === Throws::class);
    }

    /** The union of the attribute's exception classes and the docblock throw type, or null when there is neither. */
    public static function throwType(?Type $docblockType, AttributeReflection ...$attributes): ?Type
    {
        $types = $docblockType === null ? [] : [$docblockType];
        foreach ($attributes as $attribute) {
            if ($attribute->getName() !== Throws::class) {
                continue;
            }
            foreach ($attribute->getArgumentTypes() as $argumentType) {
                foreach ($argumentType->getConstantStrings() as $className) {
                    $types[] = new ObjectType($className->getValue());
                }
            }
        }

        return $types === [] ? null : TypeCombinator::union(...$types);
    }
}
