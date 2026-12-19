<?php

declare(strict_types=1);

namespace Icphp\Core\Collection;

/**
 * Base of every <X>List: an immutable, zero-indexed list of one item type.
 *
 * @template T
 * @implements \IteratorAggregate<int, T>
 */
abstract class TypedList implements \Countable, \IteratorAggregate
{
    final public function isEmpty(): bool
    {
        return $this->count() === 0;
    }
}
