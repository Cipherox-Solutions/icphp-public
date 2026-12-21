<?php

declare(strict_types=1);

namespace App\Spaces\Billing\Domain;

use App\Surfaces\Ui\Banner;

final readonly class Receipt
{
    public function __construct(public Banner $banner)
    {
    }
}
