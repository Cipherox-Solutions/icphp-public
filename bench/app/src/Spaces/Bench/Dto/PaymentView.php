<?php

declare(strict_types=1);

namespace App\Spaces\Bench\Dto;

final readonly class PaymentView
{
    public function __construct(public int $id, public int $amountCents) {}
}
