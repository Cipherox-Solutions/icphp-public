<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests;

use Icphp\Actions\ActionReader;
use Icphp\Actions\All;
use Icphp\Actions\InvalidAction;
use Icphp\Actions\Tests\Fixture\Billing\ListPayments;
use Icphp\Actions\Tests\Fixture\Billing\Payments;
use Icphp\Actions\Tests\Fixture\Billing\RefundPayment;
use Icphp\Actions\Tests\Fixture\Billing\RefundRequest;
use Icphp\Actions\Tests\Fixture\Invalid\ForeignPermission;
use Icphp\Actions\Tests\Fixture\Invalid\MismatchedPlan;
use Icphp\Actions\Tests\Fixture\Invalid\NoSpace;
use Icphp\Actions\Tests\Fixture\Invalid\ScalarParameter;
use Icphp\Actions\Tests\Fixture\TestSurface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ActionReaderTest extends TestCase
{
    public function testReadsEveryAttribute(): void
    {
        $action = ActionReader::read(RefundPayment::class);

        self::assertSame('billing.refund-payment', $action->name->id());
        self::assertSame('Refund part or all of a payment.', $action->description);
        self::assertSame('billing.refund', $action->permission);
        self::assertFalse($action->isPublic);
        self::assertFalse($action->reads);
        self::assertSame(RefundRequest::class, $action->inputClass);
        self::assertTrue($action->takesEffects);
        self::assertTrue($action->plans);
        self::assertTrue($action->isExposedTo(TestSurface::class));
        self::assertSame([All::class], $action->surfaces->toArray());
    }

    public function testReadsPublicReadingActions(): void
    {
        $action = ActionReader::read(ListPayments::class);

        self::assertTrue($action->isPublic);
        self::assertTrue($action->reads);
        self::assertNull($action->inputClass);
        self::assertFalse($action->takesEffects);
        self::assertFalse($action->plans);
        self::assertTrue($action->isExposedTo(TestSurface::class));
        self::assertFalse($action->isExposedTo(All::class . 'Other'));
    }

    public function testTellsActionsApart(): void
    {
        self::assertTrue(ActionReader::isAction(RefundPayment::class));
        self::assertFalse(ActionReader::isAction(Payments::class));
        self::assertFalse(ActionReader::isAction('No\\Such\\Class'));
    }

    #[DataProvider('invalidActions')]
    public function testRejectsBrokenActions(string $class, string $message): void
    {
        $this->expectException(InvalidAction::class);
        $this->expectExceptionMessage($message);

        ActionReader::read($class);
    }

    public static function invalidActions(): \Generator
    {
        yield 'no space' => [NoSpace::class, "#[Space('name')]"];
        yield 'foreign permission' => [ForeignPermission::class, 'must start with its space, "billing."'];
        yield 'scalar parameter' => [ScalarParameter::class, 'must be the input DTO or Effects'];
        yield 'plan with another input' => [MismatchedPlan::class, 'plan() takes exactly the input of __invoke()'];
        yield 'not an action' => [Payments::class, 'no #[Action] attribute'];
    }
}
