<?php

declare(strict_types=1);

namespace App\Spaces\Billing\Domain;

use App\Spaces\Billing\Actions\RefundPayment;
use App\Spaces\Billing\Dto\RefundRequest;

final readonly class Auditor
{
    public function __construct(private RefundPayment $refund) {}

    public function audit(): void
    {
        $this->refund->__invoke(new RefundRequest(1, 100));
    }
}
