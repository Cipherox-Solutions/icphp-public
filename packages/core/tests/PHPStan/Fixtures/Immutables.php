<?php

declare(strict_types=1);

namespace Fixture\Immutables;

use Icphp\Core\Attribute\Immutable;
use Icphp\Core\Attribute\Pure;
use Icphp\Core\IntList;
use Icphp\Core\StringList;

enum Currency: string
{
    case Eur = 'EUR';
}

#[Immutable]
final readonly class Money
{
    public function __construct(public int $amount, public Currency $currency, public ?\DateTimeImmutable $at = null)
    {
    }

    #[Pure]
    public function add(self $other): self
    {
        return new self($this->amount + $other->amount, $this->currency);
    }
}

#[Immutable]
final class Counter // error
{
    public int $value = 0;
}

#[Immutable]
final readonly class Holder // error
{
    public function __construct(public \DateTime $at)
    {
    }
}

#[Immutable]
final readonly class Tags
{
    public function __construct(public StringList $names)
    {
    }
}

#[Immutable]
final readonly class Bag // error
{
    public function __construct(public \ArrayObject $items)
    {
    }
}

#[Immutable]
final readonly class Wrapper // error: untyped array may hold objects
{
    public function __construct(public Money $money, public array $codes = [])
    {
    }
}

#[Immutable]
abstract class Shape
{
    public function __construct(public readonly int $sides)
    {
    }
}

final class Blob extends Shape // error
{
    public int $size = 0;
}

final class Plain
{
    public int $value = 0;
}

#[Immutable]
final class Statics // error
{
    public static int $shared = 0;
}

#[Immutable]
final readonly class Ids
{
    public function __construct(public IntList|int $ids)
    {
    }
}

/** @extends \Icphp\Core\Collection\TypedList<int> */
final class HandList extends \Icphp\Core\Collection\TypedList
{
    public array $items = [];

    public function count(): int
    {
        return count($this->items);
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    public function toArray(): array
    {
        return $this->items;
    }
}

#[Immutable]
final readonly class HandHolder // error: a hand-written list is not trusted
{
    public function __construct(public HandList $list)
    {
    }
}
