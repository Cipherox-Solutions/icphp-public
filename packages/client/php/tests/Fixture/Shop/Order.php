<?php

declare(strict_types=1);

namespace Icphp\Client\Tests\Fixture\Shop;

use Icphp\Core\IntMap;

final readonly class Order
{
    public function __construct(public int $id, public OrderLineList $lines, public IntMap $totals, public bool $paid)
    {
    }
}
