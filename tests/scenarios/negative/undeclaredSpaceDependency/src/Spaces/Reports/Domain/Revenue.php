<?php

declare(strict_types=1);

namespace App\Spaces\Reports\Domain;

use App\Spaces\Billing\Domain\Money;

final readonly class Revenue
{
    public function __construct(public Money $total)
    {
    }
}
