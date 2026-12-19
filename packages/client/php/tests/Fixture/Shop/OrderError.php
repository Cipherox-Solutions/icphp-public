<?php

declare(strict_types=1);

namespace Icphp\Client\Tests\Fixture\Shop;

use Icphp\Actions\Attribute\Status;

enum OrderError
{
    #[Status(409)]
    case OutOfStock;
    case ShopClosed;
}
