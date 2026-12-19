<?php

declare(strict_types=1);

namespace Icphp\Client\Tests\Fixture\Shop;

final readonly class OrderLine
{
    public function __construct(public int $productId, public int $quantity)
    {
    }
}
