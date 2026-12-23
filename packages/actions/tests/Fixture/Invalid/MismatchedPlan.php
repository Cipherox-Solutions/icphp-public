<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests\Fixture\Invalid;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\PublicAccess;
use Icphp\Actions\Attribute\Space;
use Icphp\Actions\Tests\Fixture\Billing\RefundRequest;

#[Action, Space('billing'), PublicAccess]
final readonly class MismatchedPlan
{
    public function plan(int $paymentId): int
    {
        return $paymentId;
    }

    public function __invoke(RefundRequest $request): int
    {
        return $request->paymentId;
    }
}
