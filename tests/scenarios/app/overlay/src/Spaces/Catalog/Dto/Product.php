<?php

declare(strict_types=1);

namespace App\Spaces\Catalog\Dto;

final readonly class Product
{
    public function __construct(
        public string $sku,
        public string $name,
        public int $priceCents,
    ) {}
}
