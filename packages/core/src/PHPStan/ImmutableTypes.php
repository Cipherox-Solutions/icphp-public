<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan;

use Icphp\Core\Attribute\Immutable;
use Icphp\Core\Collection\TypedList;
use Icphp\Core\Collection\TypedMap;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ObjectWithoutClassType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/** Decides whether a value of a type can never change after it is built. */
final readonly class ImmutableTypes
{
    private const array IMMUTABLE_CLASSES = [\DateTimeImmutable::class, \DateTimeZone::class];

    public function __construct(private GeneratedFiles $generatedFiles)
    {
    }

    /** Whether the class or one of its ancestors or interfaces carries #[Immutable]. */
    public static function isMarked(ClassReflection $class): bool
    {
        foreach ([$class, ...$class->getParents(), ...$class->getInterfaces()] as $candidate) {
            if (ClassFacts::hasAttribute($candidate, Immutable::class)) {
                return true;
            }
        }

        return false;
    }

    /** $visiting: classes already on the stack, assumed immutable to break cycles. */
    public function isImmutable(Type $type, string ...$visiting): bool
    {
        if ($type->isNull()->yes()) {
            return true;
        }
        $type = TypeCombinator::removeNull($type);
        if ($type->isScalar()->yes() || $type->isEnum()->yes()) {
            return true;
        }
        if ($type->isArray()->yes()) {
            return $this->isImmutable($type->getIterableKeyType(), ...$visiting) && $this->isImmutable($type->getIterableValueType(), ...$visiting);
        }
        if ($type->isObject()->maybe()) {
            // A union of objects and values, such as IntList|int: check each side on its own.
            $objects = TypeCombinator::intersect($type, new ObjectWithoutClassType());
            $values = TypeCombinator::remove($type, new ObjectWithoutClassType());

            return $values->isObject()->no() && $objects->isObject()->yes()
                && $this->isImmutable($values, ...$visiting) && $this->isImmutable($objects, ...$visiting);
        }
        $classes = $type->getObjectClassReflections();
        if ($classes === [] || !$type->isObject()->yes()) {
            return false;
        }

        return array_all($classes, fn (ClassReflection $class): bool => $this->classIsImmutable($class, $type, ...$visiting));
    }

    /**
     * A class whose own shape guarantees immutability: properties all readonly with immutable types, and no
     * subclass can add state (final, readonly, or #[Immutable], which the rule checks on every subclass).
     */
    public function classIsImmutable(ClassReflection $class, ?Type $asType = null, string ...$visiting): bool
    {
        if (in_array($class->getName(), $visiting, true) || in_array($class->getName(), self::IMMUTABLE_CLASSES, true)) {
            return true;
        }
        if ($class->isEnum()) {
            return true;
        }
        $visiting[] = $class->getName();
        // Only generated lists and maps are trusted: their methods return new instances.
        if ($asType !== null && $class->isSubclassOf(TypedList::class) && $this->isGenerated($class)) {
            return $this->isImmutable($asType->getTemplateType(TypedList::class, 'T'), ...$visiting);
        }
        if ($asType !== null && $class->isSubclassOf(TypedMap::class) && $this->isGenerated($class)) {
            return $this->isImmutable($asType->getTemplateType(TypedMap::class, 'K'), ...$visiting)
                && $this->isImmutable($asType->getTemplateType(TypedMap::class, 'V'), ...$visiting);
        }
        if ($class->isInterface()) {
            return self::isMarked($class);
        }
        if (!$class->isFinal() && !$class->isReadOnly() && !self::isMarked($class)) {
            return false;
        }

        return $this->firstMutableProperty($class, ...$visiting) === null;
    }

    /** The first property, own or inherited, that is static, not readonly, or holds a mutable type. */
    public function firstMutableProperty(ClassReflection $class, string ...$visiting): ?string
    {
        foreach ([$class, ...$class->getParents()] as $owner) {
            foreach ($owner->getNativeReflection()->getProperties() as $property) {
                if ($property->getDeclaringClass()->getName() !== $owner->getName()) {
                    continue;
                }
                $name = $property->getName();
                $reflection = $owner->getNativeProperty($name);
                if ($property->isStatic() || !$property->isReadOnly() || !$this->isImmutable($reflection->getReadableType(), ...$visiting, ...[$class->getName()])) {
                    return $name;
                }
            }
        }

        return null;
    }

    private function isGenerated(ClassReflection $class): bool
    {
        $file = $class->getFileName();

        return $file !== null && $this->generatedFiles->contains($file);
    }
}
