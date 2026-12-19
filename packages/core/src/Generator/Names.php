<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

final readonly class Names
{
    public static function shortName(string $className): string
    {
        $position = strrpos($className, '\\');

        return $position === false ? $className : substr($className, $position + 1);
    }

    public static function namespaceOf(string $className): string
    {
        $position = strrpos($className, '\\');

        return $position === false ? '' : substr($className, 0, $position);
    }

    public static function qualify(string $namespace, string $shortName): string
    {
        return $namespace === '' ? $shortName : $namespace . '\\' . $shortName;
    }

    public static function normalize(string $className): string
    {
        return ltrim($className, '\\');
    }
}
