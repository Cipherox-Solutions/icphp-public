<?php

declare(strict_types=1);

namespace Fixture\Billing;

use Icphp\Actions\All;
use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\PublicAccess;
use Icphp\Actions\Attribute\Space;

#[Action, Space('billing'), Permission('billing.refund'), Expose(All::class)]
final class Guarded
{
    public function __invoke(): int
    {
        return 1;
    }
}

#[Action, Space('billing'), PublicAccess, Expose(All::class)]
final class Open
{
    public function __invoke(): int
    {
        return 1;
    }
}

#[Action, Space('billing'), Expose(All::class)]
final class Unguarded
{
    public function __invoke(): int
    {
        return 1;
    }
}

#[Action]
#[Space('billing')]
#[Permission('billing.both')]
#[PublicAccess]
final class Both
{
    public function __invoke(): int
    {
        return 1;
    }
}

final class NotAnAction
{
}
