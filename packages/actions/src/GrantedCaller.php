<?php

declare(strict_types=1);

namespace Icphp\Actions;

use Icphp\Core\StringList;

/**
 * A caller with a fixed list of granted permissions. "billing.*" grants every permission in a space; "*" grants all.
 */
final readonly class GrantedCaller implements Caller
{
    public function __construct(private string $id, public StringList $permissions)
    {
    }

    public static function anonymous(): self
    {
        return new self('', new StringList());
    }

    public static function of(string $id, string ...$permissions): self
    {
        if ($id === '') {
            throw new \InvalidArgumentException('A granted caller needs an id; use GrantedCaller::anonymous() for nobody.');
        }

        return new self($id, new StringList(...array_values($permissions)));
    }

    #[\Override]
    public function id(): string
    {
        return $this->id;
    }

    #[\Override]
    public function isAuthenticated(): bool
    {
        return $this->id !== '';
    }

    #[\Override]
    public function can(string $permission): bool
    {
        foreach ($this->permissions as $granted) {
            if ($granted === '*' || $granted === $permission) {
                return true;
            }
            if (str_ends_with($granted, '.*') && str_starts_with($permission, substr($granted, 0, -1))) {
                return true;
            }
        }

        return false;
    }
}
