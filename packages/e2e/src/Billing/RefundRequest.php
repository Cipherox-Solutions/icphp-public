<?php

declare(strict_types=1);

namespace App\Billing;

final readonly class RefundRequest
{
    public function __construct(public int $paymentId, public int $amountCents, public ?string $reason = null)
    {
    }
}
