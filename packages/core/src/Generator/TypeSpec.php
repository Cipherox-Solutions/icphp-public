<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

use Icphp\Core\Attribute\Throws;

/** One class the generator writes. */
final readonly class TypeSpec
{
    private function __construct(
        public CollectionKind $kind,
        public string $className,
        public string $path,
        public TypeRef $value,
        public ?MapKey $key,
        public ?TypeRef $error,
    ) {
    }

    public static function list(string $className, string $path, TypeRef $value): self
    {
        return new self(CollectionKind::List, $className, $path, $value, null, null);
    }

    public static function map(string $className, string $path, MapKey $key, TypeRef $value): self
    {
        return new self(CollectionKind::Map, $className, $path, $value, $key, null);
    }

    #[Throws(\InvalidArgumentException::class)]
    public static function result(string $className, string $path, TypeRef $value, TypeRef $error): self
    {
        if ($error->scalar) {
            throw new \InvalidArgumentException(sprintf('%s: the error type must be an enum or a DTO, not %s.', $className, $error->name));
        }

        return new self(CollectionKind::Result, $className, $path, $value, null, $error);
    }

    public function namespace(): string
    {
        return Names::namespaceOf($this->className);
    }

    public function shortName(): string
    {
        return Names::shortName($this->className);
    }

    public function sources(): string
    {
        $sources = [$this->value->name];
        if ($this->key !== null && $this->key->kind !== KeyKind::String) {
            array_unshift($sources, $this->key->type->name);
        }
        if ($this->error !== null) {
            $sources[] = $this->error->name;
        }

        return implode(' and ', $sources);
    }
}
