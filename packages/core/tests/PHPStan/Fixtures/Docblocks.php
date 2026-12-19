<?php

declare(strict_types=1);

namespace Fixture\Docblocks;

/**
 * Prose that mentions @throws is fine, and so is @deprecated below.
 *
 * @deprecated Use something else.
 */
final class Holder
{
    /** @var int */
    private int $count = 0;

    /**
     * @param int $count
     * @return int
     */
    public function bump(int $count): int
    {
        return $this->count + $count;
    }

    /** @throws \RuntimeException */
    public function fail(): never
    {
        throw new \RuntimeException('x');
    }

    /** @phpstan-return list<int> */
    public function numbers(): \ArrayIterator
    {
        return new \ArrayIterator([]);
    }
}
