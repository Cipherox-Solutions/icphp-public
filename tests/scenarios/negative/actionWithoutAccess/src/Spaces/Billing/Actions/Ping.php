<?php

declare(strict_types=1);

namespace App\Spaces\Billing\Actions;

use App\Spaces\Billing\Dto\Refund;
use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Space;

#[Action('Answer a ping.')]
#[Space('billing')]
final readonly class Ping
{
    public function __invoke(Refund $refund): Refund
    {
        return $refund;
    }
}
