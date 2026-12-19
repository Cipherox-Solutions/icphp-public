<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

use Icphp\Core\Attribute\Throws;

/** A value, key or error type of a generated class: a scalar or a class name. */
final readonly class TypeRef
{
    private const array SCALARS = ['int', 'string', 'float', 'bool'];

    private function __construct(public string $name, public bool $scalar)
    {
    }

    #[Throws(\InvalidArgumentException::class)]
    public static function parse(string $name): self
    {
        $normalized = Names::normalize($name);
        if (in_array(strtolower($normalized), self::SCALARS, true)) {
            return new self(strtolower($normalized), true);
        }
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\\\\[A-Za-z_][A-Za-z0-9_]*)*$/', $normalized) !== 1) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a class name or one of int, string, float, bool.', $name));
        }

        return new self($normalized, false);
    }

    public function render(): string
    {
        return $this->scalar ? $this->name : '\\' . $this->name;
    }

    public function check(string $variable): string
    {
        return match ($this->name) {
            'int' => sprintf('is_int(%s)', $variable),
            'string' => sprintf('is_string(%s)', $variable),
            'float' => sprintf('(is_float(%1$s) || is_int(%1$s))', $variable),
            'bool' => sprintf('is_bool(%s)', $variable),
            default => sprintf('%s instanceof %s', $variable, $this->render()),
        };
    }

    public function coerce(string $variable): string
    {
        return $this->name === 'float' ? sprintf('(float) %s', $variable) : $variable;
    }
}
