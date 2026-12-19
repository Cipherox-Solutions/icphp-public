<?php

declare(strict_types=1);

namespace Icphp\Client\Tests\Fixture\Shop;

use Icphp\Actions\All;
use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;
use Icphp\Core\IntMap;

#[Action('Places an order; the description has a */ in it.')]
#[Space('shop')]
#[Permission('shop.order')]
#[Expose(All::class)]
final readonly class PlaceOrder
{
    public function __invoke(OrderRequest $request): OrderResult
    {
        if ($request->lines->count() === 0) {
            return OrderResult::err(OrderError::OutOfStock);
        }

        return OrderResult::ok(new Order(7, $request->lines, new IntMap()->with('EUR', 1250), false));
    }
}
