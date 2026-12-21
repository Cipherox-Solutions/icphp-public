<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests\Inspect;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Inspect\Inspector;
use Icphp\Actions\Tests\Fixture\Billing\ListPayments;
use Icphp\Actions\Tests\Fixture\Billing\RefundPayment;
use Icphp\Core\Space\SpaceDefinition;
use Icphp\Core\Space\SpaceDefinitionList;
use Icphp\Core\Space\SpaceRegistry;
use Icphp\Core\StringList;
use PHPUnit\Framework\TestCase;

final class InspectorTest extends TestCase
{
    public function testListsActionsWithPermissionSurfacesAndInput(): void
    {
        $actions = json_decode(self::inspector()->actionsJson(), false, flags: JSON_THROW_ON_ERROR);
        self::assertInstanceOf(\stdClass::class, $actions);
        self::assertIsArray($actions->actions);
        $items = $actions->actions;
        $list = array_shift($items);
        $refund = array_shift($items);

        self::assertInstanceOf(\stdClass::class, $list);
        self::assertInstanceOf(\stdClass::class, $refund);
        self::assertSame('billing.list-payments', $list->id);
        self::assertTrue($list->public);
        self::assertTrue($list->reads);
        self::assertSame('billing.refund-payment', $refund->id);
        self::assertSame('billing.refund', $refund->permission);
        self::assertFalse($refund->public);
        self::assertSame('Refund part or all of a payment.', $refund->description);
        self::assertInstanceOf(\stdClass::class, $refund->input);
        self::assertSame(['paymentId', 'amountCents', 'reason'], array_keys(get_object_vars($refund->input)));
    }

    public function testListsPermissionsAndPublicActions(): void
    {
        self::assertJsonStringEqualsJsonString(
            '{"permissions":{"billing.refund":["billing.refund-payment"]},"public":["billing.list-payments"]}',
            self::inspector()->permissionsJson(),
        );
    }

    public function testListsEnabledSpacesWithTheirActions(): void
    {
        self::assertJsonStringEqualsJsonString(
            '{"spaces":[{"name":"billing","dependsOn":[],"actions":["billing.list-payments","billing.refund-payment"]}]}',
            self::inspector()->spacesJson(),
        );
    }

    private static function inspector(): Inspector
    {
        $registry = ActionRegistry::fromClasses(new StringList(RefundPayment::class, ListPayments::class));
        $spaces = SpaceRegistry::of(new SpaceDefinitionList(new SpaceDefinition('billing', 'Fixture\\Space', 'Billing', new StringList())));

        return new Inspector($registry, $spaces);
    }
}
