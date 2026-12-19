<?php

declare(strict_types=1);

namespace Icphp\Actions\Schema;

use Icphp\Actions\ActionDefinition;
use Icphp\Core\Collection\TypedList;
use Icphp\Core\Collection\TypedMap;
use Icphp\Core\Result;
use Icphp\Core\StringList;

/** Builds schemas from native types: scalars, enums, DTOs (constructor parameters), generated Lists and Maps. */
final class TypeSchemas
{
    private StringList $visiting;

    public function __construct()
    {
        $this->visiting = new StringList();
    }

    /** The type an ok call returns: the value() type of a Result, else the declared type; null for void. */
    public static function outputType(ActionDefinition $action): ?\ReflectionType
    {
        $type = new \ReflectionMethod($action->class, '__invoke')->getReturnType();
        if ($type instanceof \ReflectionNamedType && !$type->isBuiltin() && is_a($type->getName(), Result::class, true)) {
            return new \ReflectionMethod($type->getName(), 'value')->getReturnType();
        }
        if ($type instanceof \ReflectionNamedType && in_array($type->getName(), ['void', 'null', 'never'], true)) {
            return null;
        }

        return $type;
    }

    /** The error type of a Result return, or an empty string when the action cannot fail with a Result. */
    public static function errorClass(ActionDefinition $action): string
    {
        $type = new \ReflectionMethod($action->class, '__invoke')->getReturnType();
        if (!$type instanceof \ReflectionNamedType || $type->isBuiltin() || !is_a($type->getName(), Result::class, true)) {
            return '';
        }
        $error = new \ReflectionMethod($type->getName(), 'error')->getReturnType();

        return $error instanceof \ReflectionNamedType && !$error->isBuiltin() ? $error->getName() : '';
    }

    public function ofType(?\ReflectionType $type): \stdClass
    {
        if ($type === null) {
            return new \stdClass();
        }
        if ($type instanceof \ReflectionUnionType || $type instanceof \ReflectionIntersectionType) {
            $schema = new \stdClass();
            $schema->anyOf = array_map(fn (\ReflectionType $inner): \stdClass => $this->ofType($inner), $type->getTypes());

            return $schema;
        }
        if (!$type instanceof \ReflectionNamedType) {
            throw new \LogicException(sprintf('Unsupported type %s.', (string) $type));
        }
        $schema = $type->isBuiltin() ? self::builtin($type->getName()) : $this->ofClass($type->getName());
        if ($type->allowsNull() && $type->getName() !== 'null' && $type->getName() !== 'mixed') {
            return self::nullable($schema);
        }

        return $schema;
    }

    public function ofClass(string $class): \stdClass
    {
        $schema = new \stdClass();
        if (is_a($class, \DateTimeInterface::class, true)) {
            $schema->type = 'string';
            $schema->format = 'date-time';

            return $schema;
        }
        if (enum_exists($class)) {
            return self::enum($class);
        }
        if (!class_exists($class)) {
            throw new \LogicException(sprintf('Type %s does not exist.', $class));
        }
        if (is_a($class, TypedList::class, true)) {
            $schema->type = 'array';
            $schema->items = $this->ofType(new \ReflectionMethod($class, 'get')->getReturnType());

            return $schema;
        }
        if (is_a($class, TypedMap::class, true)) {
            $schema->type = 'object';
            $schema->additionalProperties = $this->ofType(new \ReflectionMethod($class, 'get')->getReturnType());

            return $schema;
        }

        return $this->object($class);
    }

    private function object(string $class): \stdClass
    {
        if ($this->visiting->contains($class)) {
            throw new \LogicException(sprintf('DTO %s refers to itself; recursive DTOs have no JSON Schema here.', $class));
        }
        $outer = $this->visiting;
        $this->visiting = $outer->with($class);
        $schema = new \stdClass();
        $schema->type = 'object';
        $schema->properties = new \stdClass();
        $required = [];
        $constructor = class_exists($class) ? new \ReflectionClass($class)->getConstructor() : null;
        foreach ($constructor?->getParameters() ?? [] as $parameter) {
            $schema->properties->{$parameter->getName()} = $this->ofType($parameter->getType());
            if (!$parameter->isOptional()) {
                $required[] = $parameter->getName();
            }
        }
        if ($required !== []) {
            $schema->required = $required;
        }
        $schema->additionalProperties = false;
        $this->visiting = $outer;

        return $schema;
    }

    private static function builtin(string $name): \stdClass
    {
        $schema = new \stdClass();
        $type = match ($name) {
            'int' => 'integer',
            'float' => 'number',
            'string' => 'string',
            'bool', 'true', 'false' => 'boolean',
            'null', 'void' => 'null',
            'mixed' => null,
            default => throw new \LogicException(sprintf('Type %s has no JSON Schema; use a DTO, a List or a Map.', $name)),
        };
        if ($type !== null) {
            $schema->type = $type;
        }

        return $schema;
    }

    private static function enum(string $class): \stdClass
    {
        $schema = new \stdClass();
        $values = [];
        $isInt = false;
        if (enum_exists($class)) {
            foreach ($class::cases() as $case) {
                $values[] = $case instanceof \BackedEnum ? $case->value : $case->name;
                $isInt = $isInt || ($case instanceof \BackedEnum && is_int($case->value));
            }
        }
        $schema->type = $isInt ? 'integer' : 'string';
        $schema->enum = $values;

        return $schema;
    }

    private static function nullable(\stdClass $schema): \stdClass
    {
        $type = $schema->type ?? null;
        if (is_string($type) && !property_exists($schema, 'enum')) {
            $schema->type = [$type, 'null'];

            return $schema;
        }
        $nullable = new \stdClass();
        $null = new \stdClass();
        $null->type = 'null';
        $nullable->anyOf = [$schema, $null];

        return $nullable;
    }
}
