<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan;

use PHPStan\Reflection\ClassReflection;

/** Facts about classes that several rules share. */
final readonly class ClassFacts
{
    public static function hasAttribute(ClassReflection $class, string $attribute): bool
    {
        foreach ($class->getAttributes() as $found) {
            if ($found->getName() === $attribute) {
                return true;
            }
        }

        return false;
    }

    /** PHPUnit test cases: they run once per process, never inside a long-running worker. */
    public static function isTestCase(ClassReflection $class): bool
    {
        return $class->isSubclassOf('PHPUnit\Framework\TestCase');
    }

    /** Declared by PHP itself or by a Composer package, so the project cannot change its shape. */
    public static function isOutsideProject(ClassReflection $class): bool
    {
        $file = $class->getFileName();

        return $file === null || str_contains(str_replace('\\', '/', $file), '/vendor/');
    }
}
