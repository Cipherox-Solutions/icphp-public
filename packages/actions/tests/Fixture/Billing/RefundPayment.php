<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests\Fixture\Billing;

use Icphp\Actions\All;
use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;
use Icphp\Actions\Effect\Effects;

#[Action('Refund part or all of a payment.')]
#[Space('billing')]
#[Permission('billing.refund')]
#[Expose(All::class)]
final readonly class RefundPayment
{
    public function __construct(private Payments $payments)
    {
    }

    /** What a refund would do, without doing it: the same checks, a pending refund. */
    public function plan(RefundRequest $request): RefundResult
    {
        if ($request->amountCents <= 0) {
            return RefundResult::err(RefundError::InvalidAmount);
        }
        $key = (string) $request->paymentId;
        if (!$this->payments->amounts->has($key)) {
            return RefundResult::err(RefundError::UnknownPayment);
        }
        if ($request->amountCents > $this->payments->amounts->get($key)) {
            return RefundResult::err(RefundError::ExceedsPayment);
        }

        return RefundResult::ok(new Refund($request->paymentId, $request->amountCents, RefundState::Pending));
    }

    public function __invoke(RefundRequest $request, Effects $effects): RefundResult
    {
        $plan = $this->plan($request);
        if ($plan->isErr()) {
            return $plan;
        }
        $effects->toast('Refunded.');

        return RefundResult::ok(new Refund($request->paymentId, $request->amountCents, RefundState::Done));
    }
}
