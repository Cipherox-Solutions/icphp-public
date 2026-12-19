<?php

declare(strict_types=1);

namespace Icphp\Client\Tests\Fixture\Shop;

final readonly class Product
{
    public function __construct(
        public int $id,
        public string $name,
        public Category $category,
        public float $price,
        public ?\DateTimeImmutable $addedAt,
    ) {
    }
}
