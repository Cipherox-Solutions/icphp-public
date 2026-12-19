<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

final readonly class MapKey
{
    public function __construct(public KeyKind $kind, public TypeRef $type)
    {
    }

    public static function string(): self
    {
        return new self(KeyKind::String, TypeRef::parse('string'));
    }

    public static function int(): self
    {
        return new self(KeyKind::Int, TypeRef::parse('int'));
    }

    /** The array key a map stores this key under. */
    public function index(string $variable): string
    {
        return match ($this->kind) {
            KeyKind::String, KeyKind::Int => $variable,
            KeyKind::BackedEnum => $variable . '->value',
            KeyKind::Stringable => '(string) ' . $variable,
        };
    }

    public function describe(string $variable): string
    {
        return match ($this->kind) {
            KeyKind::String => $variable,
            KeyKind::Int => sprintf('(string) %s', $variable),
            KeyKind::BackedEnum => $variable . '->name',
            KeyKind::Stringable => '(string) ' . $variable,
        };
    }

    /** Check for a key read from outside data; the value is already the right type afterwards. */
    public function check(string $variable): string
    {
        return match ($this->kind) {
            KeyKind::String => sprintf('(is_string(%1$s) || is_int(%1$s))', $variable),
            KeyKind::Int, KeyKind::BackedEnum, KeyKind::Stringable => $this->type->check($variable),
        };
    }

    public function coerce(string $variable): string
    {
        return $this->kind === KeyKind::String ? sprintf('(string) %s', $variable) : $variable;
    }

    public function hasArrayForm(): bool
    {
        return $this->kind === KeyKind::String || $this->kind === KeyKind::Int;
    }
}
