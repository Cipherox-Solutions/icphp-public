<?php

declare(strict_types=1);

namespace App\Spaces\Billing\Dto;

final readonly class SettleRequest
{
    public function __construct(public int $paymentId) {}
}
