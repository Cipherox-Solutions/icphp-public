<?php

declare(strict_types=1);

namespace Icphp\Actions;

use Icphp\Core\Collection\TypedList;
use Icphp\Core\Collection\TypedMap;
use Icphp\Core\Result;

/** Turns an action's output (DTOs, enums, Lists, Maps, scalars) into plain values that encode to JSON. */
final readonly class Normalizer
{
    public static function normalize(mixed $value): mixed
    {
        return match (true) {
            $value === null, is_scalar($value) => $value,
            $value instanceof \BackedEnum => $value->value,
            $value instanceof \UnitEnum => $value->name,
            $value instanceof Result => throw new \LogicException('A Result is unwrapped by the Pipeline, never normalized.'),
            $value instanceof \JsonSerializable => self::normalize($value->jsonSerialize()),
            $value instanceof \DateTimeInterface => $value->format(\DateTimeInterface::ATOM),
            $value instanceof TypedMap => self::map($value),
            $value instanceof TypedList, $value instanceof \Traversable => self::list($value),
            is_array($value) => array_map(self::normalize(...), $value),
            is_object($value) => self::object($value),
            default => throw new \LogicException(sprintf('Cannot normalize a value of type %s.', get_debug_type($value))),
        };
    }

    public static function toJson(mixed $value, bool $pretty = false): string
    {
        try {
            return json_encode(self::normalize($value), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_PRESERVE_ZERO_FRACTION | ($pretty ? \JSON_PRETTY_PRINT : 0));
        } catch (\JsonException $error) {
            throw new \LogicException('Output cannot be encoded as JSON (NAN, INF or invalid UTF-8): ' . $error->getMessage(), 0, $error);
        }
    }

    private static function map(object $map): \stdClass
    {
        if (!$map instanceof TypedMap) {
            throw new \LogicException('Expected a TypedMap.');
        }
        $object = new \stdClass();
        foreach ($map as $key => $item) {
            $name = match (true) {
                $key instanceof \BackedEnum => (string) $key->value,
                $key instanceof \Stringable => (string) $key,
                is_int($key), is_string($key) => (string) $key,
                default => throw new \LogicException(sprintf('Cannot use a %s as a JSON object key.', get_debug_type($key))),
            };
            $object->{$name} = self::normalize($item);
        }

        return $object;
    }

    private static function list(object $items): mixed
    {
        if (!$items instanceof \Traversable) {
            throw new \LogicException('Expected a Traversable.');
        }
        $list = [];
        foreach ($items as $item) {
            $list[] = self::normalize($item);
        }

        return $list;
    }

    private static function object(object $value): \stdClass
    {
        $object = new \stdClass();
        foreach (get_object_vars($value) as $name => $property) {
            $object->{$name} = self::normalize($property);
        }

        return $object;
    }
}
