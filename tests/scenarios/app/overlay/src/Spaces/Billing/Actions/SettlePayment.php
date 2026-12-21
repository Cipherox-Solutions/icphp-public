<?php

declare(strict_types=1);

namespace App\Spaces\Billing\Actions;

use App\Spaces\Billing\Dto\SettleRequest;
use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;
use Icphp\Core\Attribute\Backoff;
use Icphp\Core\Attribute\Retry;
use Icphp\Core\Attribute\Throws;
use Icphp\Jobs\Job;

/** The scenario leaves PAYMENT_GATEWAY_UP unset, so the job is retried twice, then fails for good. */
#[Action('Settle a payment with the gateway.')]
#[Space('billing')]
#[Permission('billing.settle')]
#[Retry(times: 2, backoff: Backoff::Fixed, delaySeconds: 1)]
#[Expose(Job::class)]
final readonly class SettlePayment
{
    #[Throws(\RuntimeException::class)]
    public function __invoke(SettleRequest $request): void
    {
        if (getenv('PAYMENT_GATEWAY_UP') !== '1') {
            throw new \RuntimeException(sprintf('Payment gateway unavailable for payment %d.', $request->paymentId));
        }
    }
}
