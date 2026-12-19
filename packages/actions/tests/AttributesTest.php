<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests;

use Icphp\Actions\ActionName;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;
use Icphp\Actions\Attribute\Status;
use PHPUnit\Framework\TestCase;

final class AttributesTest extends TestCase
{
    public function testSpaceIsLowercaseKebab(): void
    {
        self::assertSame('user-admin', new Space('user-admin')->name);
        $this->expectException(\InvalidArgumentException::class);
        new Space('Billing');
    }

    public function testPermissionIsDotted(): void
    {
        self::assertSame('billing.refund', new Permission('billing.refund')->name);
        $this->expectException(\InvalidArgumentException::class);
        new Permission('refund');
    }

    public function testExposeNeedsASurface(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Expose();
    }

    public function testStatusIsAnErrorCode(): void
    {
        self::assertSame(404, new Status(404)->code);
        $this->expectException(\InvalidArgumentException::class);
        new Status(200);
    }

    public function testNameSpellings(): void
    {
        $name = ActionName::of('billing', 'RefundPayment');

        self::assertSame('billing.refund-payment', $name->id());
        self::assertSame('/billing/refund-payment', $name->path());
        self::assertSame('billing:refund-payment', $name->command());
        self::assertSame('billing_refund_payment', $name->tool());
        self::assertSame('billingRefundPayment', $name->camel());
        self::assertSame('user-admin.list-users', ActionName::of('user-admin', 'ListUsers')->id());
        self::assertSame('userAdminListUsers', ActionName::of('user-admin', 'ListUsers')->camel());
    }
}
