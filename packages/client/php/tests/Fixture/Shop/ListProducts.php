<?php

declare(strict_types=1);

namespace Icphp\Client\Tests\Fixture\Shop;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\PublicAccess;
use Icphp\Actions\Attribute\Space;
use Icphp\Core\Attribute\Reads;
use Icphp\Rest\Rest;

#[Action('Lists the products, filtered.')]
#[Space('shop')]
#[PublicAccess]
#[Expose(Rest::class)]
#[Reads]
final readonly class ListProducts
{
    public function __invoke(ProductFilter $filter): ProductList
    {
        return new ProductList(new Product(1, 'Atlas', $filter->category ?? Category::Books, 12.5, null));
    }
}
