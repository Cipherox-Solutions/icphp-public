<?php

declare(strict_types=1);

namespace App\Spaces\Catalog\Domain;

use App\Spaces\Billing\Domain\Money;

/** Uses billing's Money, which CatalogSpace declares with #[DependsOn('billing')]. */
final readonly class Price
{
    public function __construct(public Money $amount)
    {
    }
}
