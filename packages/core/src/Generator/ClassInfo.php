<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

use Icphp\Core\StringList;

/** What the scanner learned about one class-like declared in the project. */
final readonly class ClassInfo
{
    public function __construct(
        public string $name,
        public string $file,
        public ClassLikeKind $kind,
        public bool $abstract,
        public bool $final,
        public bool $readonly,
        public ?string $parent,
        public StringList $attributes,
        public bool $stringable,
        public bool $backedEnum,
        public bool $generated,
    ) {
    }

    public function hasAttribute(string $attribute): bool
    {
        return $this->attributes->contains(Names::normalize($attribute));
    }
}
