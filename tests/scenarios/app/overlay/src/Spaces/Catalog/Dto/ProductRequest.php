<?php

declare(strict_types=1);

namespace App\Spaces\Catalog\Dto;

final readonly class ProductRequest
{
    public function __construct(public string $sku) {}
}
