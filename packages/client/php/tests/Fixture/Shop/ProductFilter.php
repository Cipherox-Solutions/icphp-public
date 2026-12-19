<?php

declare(strict_types=1);

namespace Icphp\Client\Tests\Fixture\Shop;

final readonly class ProductFilter
{
    public function __construct(public ?string $search = null, public ?Category $category = null, public int $page = 1)
    {
    }
}
