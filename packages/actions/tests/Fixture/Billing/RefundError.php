<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests\Fixture\Billing;

use Icphp\Actions\Attribute\Status;

enum RefundError: string
{
    case InvalidAmount = 'invalid_amount';
    #[Status(404)]
    case UnknownPayment = 'unknown_payment';
    #[Status(409)]
    case ExceedsPayment = 'exceeds_payment';
}
