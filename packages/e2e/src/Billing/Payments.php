<?php

declare(strict_types=1);

namespace App\Billing;

use Icphp\Core\IntMap;

final readonly class Payments
{
    public IntMap $amounts;

    public function __construct()
    {
        $this->amounts = new IntMap()->with('1', 5000)->with('2', 1200);
    }
}
