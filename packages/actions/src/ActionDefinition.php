<?php

declare(strict_types=1);

namespace Icphp\Actions;

use Icphp\Core\StringList;

/** Everything the surfaces need to know about one action, read once from its attributes. */
final readonly class ActionDefinition
{
    public function __construct(
        public string $class,
        public ActionName $name,
        public string $description,
        public ?string $permission,
        public bool $isPublic,
        public StringList $surfaces,
        public bool $reads,
        public ?string $inputClass,
        public bool $takesEffects,
        public bool $plans = false,
    ) {
    }

    /** The REST surface's method: GET for #[Reads], POST otherwise. */
    public function httpMethod(): string
    {
        return $this->reads ? 'GET' : 'POST';
    }

    /** Whether the surface class (for example Rest::class) serves this action. */
    public function isExposedTo(string $surfaceClass): bool
    {
        return $this->surfaces->contains(All::class) || $this->surfaces->contains($surfaceClass);
    }

    /** Deny by default: an action with neither #[Permission] nor #[PublicAccess] is refused everywhere. */
    public function isCallableBy(Caller $caller): bool
    {
        if ($this->isPublic) {
            return true;
        }

        return $this->permission !== null && $caller->can($this->permission);
    }
}
