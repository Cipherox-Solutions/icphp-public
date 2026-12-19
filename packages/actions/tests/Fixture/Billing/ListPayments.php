<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests\Fixture\Billing;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\PublicAccess;
use Icphp\Actions\Attribute\Space;
use Icphp\Actions\Tests\Fixture\TestSurface;
use Icphp\Core\Attribute\Reads;
use Icphp\Core\IntList;

#[Action]
#[Space('billing')]
#[PublicAccess]
#[Expose(TestSurface::class)]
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
