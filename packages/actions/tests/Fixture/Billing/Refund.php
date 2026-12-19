<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests\Fixture\Billing;

final readonly class Refund
{
    public function __construct(public int $paymentId, public int $refundedCents, public RefundState $state)
    {
    }
}
