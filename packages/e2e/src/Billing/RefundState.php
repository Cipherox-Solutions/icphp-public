<?php

declare(strict_types=1);

namespace App\Billing;

enum RefundState: string
{
    case Pending = 'pending';
    case Done = 'done';
}
