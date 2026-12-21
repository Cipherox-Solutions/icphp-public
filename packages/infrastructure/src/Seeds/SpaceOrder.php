<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds;

use Icphp\Core\Space\SpaceRegistry;
use Icphp\Core\StringList;

/**
 * The order spaces are seeded in: a space comes after the spaces it depends on. Read from the app's space
 * manifests (`fromSpaces`), or given as an explicit list (`of`).
 */
final readonly class SpaceOrder
{
    private function __construct(public StringList $spaces, private ?SpaceRegistry $registry) {}

    public static function of(string ...$spaces): self
    {
        $seen = new StringList();
        foreach ($spaces as $space) {
            if ($seen->contains($space)) {
                throw new \InvalidArgumentException(sprintf('Space "%s" is listed twice in the seed order.', $space));
            }
            $seen = $seen->with($space);
        }

        return new self($seen, null);
    }

    /** The enabled spaces, dependencies first; seeders of a disabled space are skipped. */
    public static function fromSpaces(SpaceRegistry $spaces): self
    {
        return new self($spaces->names(), $spaces);
    }

    /** Whether the space's seeders run: false for a disabled space; a space the order does not know fails. */
    public function includes(string $space): bool
    {
        if ($this->spaces->contains($space)) {
            return true;
        }
        if ($this->registry === null) {
            throw new \InvalidArgumentException(sprintf('Space "%s" has seeders but is not in the seed order (%s); add it.', $space, implode(', ', $this->spaces->toArray())));
        }
        if ($this->registry->has($space)) {
            return false;
        }

        throw new \InvalidArgumentException(sprintf('Space "%s" has seeders but no space manifest.', $space));
    }

    public function position(string $space): int
    {
        foreach ($this->spaces as $index => $name) {
            if ($name === $space) {
                return $index;
            }
        }

        throw new \InvalidArgumentException(sprintf('Space "%s" is not in the seed order (%s).', $space, implode(', ', $this->spaces->toArray())));
    }
}
