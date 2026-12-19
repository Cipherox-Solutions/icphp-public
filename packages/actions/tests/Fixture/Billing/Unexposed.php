<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests\Fixture\Billing;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;

#[Action]
#[Space('billing')]
#[Permission('billing.audit')]
final readonly class Unexposed
{
    public function __invoke(): bool
    {
        return true;
    }
}
