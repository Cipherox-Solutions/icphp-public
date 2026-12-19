<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests\Fixture\Billing;

enum RefundState: string
{
    case Pending = 'pending';
    case Done = 'done';
}
