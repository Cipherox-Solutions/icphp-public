<?php

declare(strict_types=1);

namespace App\Spaces\Bench\Actions;

use App\Spaces\Bench\Dto\PaymentView;
use App\Spaces\Bench\Dto\ShowPaymentRequest;
use App\Spaces\Billing\Domain\Payment;
use App\Spaces\Billing\Domain\PaymentId;
use App\Spaces\Billing\Domain\Payments;
use Icphp\Actions\All;
use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;
use Icphp\Core\Attribute\Reads;

/** One primary-key read through the app's Payments repository (Doctrine in the full kit). */
#[Action('Show one payment.')]
#[Space('bench')]
#[Permission('bench.show-payment')]
#[Expose(All::class)]
#[Reads]
final readonly class ShowPayment
{
    public function __construct(private Payments $payments) {}

    public function __invoke(ShowPaymentRequest $request): PaymentView
    {
        $payment = $this->payments->find(new PaymentId($request->id));
        if (!$payment instanceof Payment) {
            throw new \RuntimeException(sprintf('Payment %d is not seeded.', $request->id));
        }

        return new PaymentView($payment->id->value, $payment->amount->cents);
    }
}
