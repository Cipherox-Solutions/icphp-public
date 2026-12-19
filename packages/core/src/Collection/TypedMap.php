<?php

declare(strict_types=1);

namespace Icphp\Core\Collection;

/**
 * Base of every <X>Map: an immutable map of one key type to one value type.
 *
 * @template K
 * @template V
 * @implements \IteratorAggregate<K, V>
 */
abstract class TypedMap implements \Countable, \IteratorAggregate
{
    final public function isEmpty(): bool
    {
        return $this->count() === 0;
    }
}
