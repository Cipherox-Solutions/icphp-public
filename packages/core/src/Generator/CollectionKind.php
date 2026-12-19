<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

/** The three reserved suffixes: a class name ending in one of them is generated. */
enum CollectionKind: string
{
    case List = 'List';
    case Map = 'Map';
    case Result = 'Result';

    public static function fromClassName(string $className): ?self
    {
        $shortName = Names::shortName($className);
        foreach (self::cases() as $kind) {
            if (strlen($shortName) > strlen($kind->value) && str_ends_with($shortName, $kind->value)) {
                return $kind;
            }
        }

        return null;
    }

    public function baseName(string $className): string
    {
        return substr(Names::shortName($className), 0, -strlen($this->value));
    }
}
