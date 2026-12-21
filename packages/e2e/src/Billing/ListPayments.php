<?php

declare(strict_types=1);

namespace App\Billing;

use Icphp\Actions\All;
use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\PublicAccess;
use Icphp\Actions\Attribute\Space;
use Icphp\Core\Attribute\Reads;
use Icphp\Core\IntList;

#[Action('List the ids of the payments that can be refunded.')]
#[Space('billing')]
#[PublicAccess]
#[Expose(All::class)]
#[Reads]
final readonly class ListPayments
{
    public function __construct(private Payments $payments)
    {
    }

    public function __invoke(): IntList
    {
        return new IntList(...array_map(intval(...), $this->payments->amounts->keys()));
    }
}
