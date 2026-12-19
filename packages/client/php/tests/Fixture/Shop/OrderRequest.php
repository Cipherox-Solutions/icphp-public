<?php

declare(strict_types=1);

namespace Icphp\Client\Tests\Fixture\Shop;

use Icphp\Core\StringMap;

final readonly class OrderRequest
{
    public function __construct(public Customer $customer, public OrderLineList $lines, public ?StringMap $notes = null)
    {
    }
}
