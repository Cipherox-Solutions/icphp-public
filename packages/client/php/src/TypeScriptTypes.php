<?php

declare(strict_types=1);

namespace Icphp\Client;

use Icphp\Core\Collection\TypedList;
use Icphp\Core\Collection\TypedMap;
use Icphp\Core\StringMap;

/**
 * TypeScript for PHP types, mirroring what the pipeline accepts and the normalizer sends: DTOs become interfaces
 * named after their class, enums unions of their values, Lists arrays and Maps records.
 */
final class TypeScriptTypes
{
    private StringMap $declarations;
    private StringMap $classes;

    public function __construct()
    {
        $this->declarations = new StringMap();
        $this->classes = new StringMap();
    }

    /** The TypeScript of a type; named types are declared on the way. A missing type is unknown. */
    public function of(?\ReflectionType $type): string
    {
        if ($type === null) {
            return 'unknown';
        }
        if ($type instanceof \ReflectionUnionType) {
            return implode(' | ', array_unique(array_map(fn (\ReflectionType $inner): string => $this->of($inner), $type->getTypes())));
        }
        if (!$type instanceof \ReflectionNamedType) {
            throw new \LogicException(sprintf('Type %s has no TypeScript form; use a DTO, a List or a Map.', (string) $type));
        }
        $name = $type->isBuiltin() ? self::builtin($type->getName()) : $this->ofClass($type->getName());
        if ($type->allowsNull() && !in_array($type->getName(), ['null', 'mixed'], true)) {
            return $name . ' | null';
        }

        return $name;
    }

    /** The TypeScript name of a class, declaring it (and what it refers to) the first time. */
    public function ofClass(string $class): string
    {
        if (is_a($class, \DateTimeInterface::class, true)) {
            return 'string';
        }
        if (is_a($class, TypedList::class, true)) {
            $item = $this->of(new \ReflectionMethod($class, 'get')->getReturnType());

            return str_contains($item, ' ') ? sprintf('Array<%s>', $item) : $item . '[]';
        }
        if (is_a($class, TypedMap::class, true)) {
            return sprintf('Record<string, %s>', $this->of(new \ReflectionMethod($class, 'get')->getReturnType()));
        }
        if (!class_exists($class)) {
            throw new \LogicException(sprintf('Type %s does not exist.', $class));
        }
        $name = new \ReflectionClass($class)->getShortName();
        if ($this->classes->has($name)) {
            if ($this->classes->get($name) !== $class) {
                throw new \LogicException(sprintf(
                    '%s and %s would both be the TypeScript type %s; rename one.',
                    $this->classes->get($name),
                    $class,
                    $name,
                ));
            }

            return $name;
        }
        $this->classes = $this->classes->with($name, $class);
        $this->declarations = $this->declarations->with($name, '');
        $declaration = enum_exists($class) ? self::enum($name, $class) : $this->object($name, $class);
        $this->declarations = $this->declarations->with($name, $declaration);

        return $name;
    }

    /** Declares the error codes of $class as a union of string literals, named after the class. */
    public function declareErrorCodes(string $class, string ...$codes): string
    {
        if (!class_exists($class)) {
            throw new \LogicException(sprintf('Error type %s does not exist.', $class));
        }
        $name = new \ReflectionClass($class)->getShortName();
        $key = $class . '#codes';
        if ($this->classes->has($name)) {
            if ($this->classes->get($name) !== $key) {
                throw new \LogicException(sprintf('%s would be the TypeScript type %s twice; rename a class.', $class, $name));
            }

            return $name;
        }
        $this->classes = $this->classes->with($name, $key);
        $this->declarations = $this->declarations->with($name, sprintf('export type %s = %s;', $name, self::literals(...$codes)));

        return $name;
    }

    /** Every declaration, sorted by name, separated by blank lines. */
    public function declarations(): string
    {
        $names = $this->declarations->keys();
        sort($names);

        return implode("\n\n", array_map(fn (string $name): string => $this->declarations->get($name), $names));
    }

    private function object(string $name, string $class): string
    {
        if (!class_exists($class)) {
            throw new \LogicException(sprintf('Class %s does not exist.', $class));
        }
        $lines = [];
        foreach (new \ReflectionClass($class)->getConstructor()?->getParameters() ?? [] as $parameter) {
            $lines[] = sprintf('  %s%s: %s;', $parameter->getName(), $parameter->isOptional() ? '?' : '', $this->of($parameter->getType()));
        }
        if ($lines === []) {
            return sprintf('export type %s = Record<string, never>;', $name);
        }

        return sprintf("export interface %s {\n%s\n}", $name, implode("\n", $lines));
    }

    private static function enum(string $name, string $class): string
    {
        $values = [];
        if (enum_exists($class)) {
            foreach ($class::cases() as $case) {
                $values[] = $case instanceof \BackedEnum ? $case->value : $case->name;
            }
        }

        return sprintf('export type %s = %s;', $name, self::literals(...$values));
    }

    private static function literals(string|int ...$values): string
    {
        if ($values === []) {
            return 'never';
        }

        return implode(' | ', array_map(static fn (string|int $value): string => is_int($value) ? (string) $value : self::quote($value), $values));
    }

    private static function quote(string $value): string
    {
        return "'" . str_replace(['\\', "'"], ['\\\\', "\\'"], $value) . "'";
    }

    private static function builtin(string $name): string
    {
        return match ($name) {
            'int', 'float' => 'number',
            'string' => 'string',
            'bool' => 'boolean',
            'true' => 'true',
            'false' => 'false',
            'null', 'void' => 'null',
            'mixed' => 'unknown',
            default => throw new \LogicException(sprintf('Type %s has no TypeScript form; use a DTO, a List or a Map.', $name)),
        };
    }
}
