<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Runtime;

use Icphp\Core\ResultNotChecked;
use Icphp\Core\Tests\Fixtures\Runtime\Color;
use Icphp\Core\Tests\Fixtures\Runtime\Item;
use Icphp\Core\Tests\Fixtures\Runtime\ItemError;
use Icphp\Core\Tests\Fixtures\Runtime\ItemList;
use Icphp\Core\Tests\Fixtures\Runtime\ItemMap;
use Icphp\Core\Tests\Fixtures\Runtime\ItemResult;
use Icphp\Core\Tests\Fixtures\Runtime\PaintMap;
use Icphp\Core\Tests\Fixtures\Runtime\Store;
use PHPUnit\Framework\TestCase;

/** Exercises the generated classes of tests/Fixtures/Runtime, which ShippedTypesTest keeps up to date. */
final class GeneratedTypesTest extends TestCase
{
    public function testListKeepsOrderAndIsImmutable(): void
    {
        $list = new ItemList(new Item('a'), new Item('b'));
        $longer = $list->with(new Item('c'));

        self::assertCount(2, $list);
        self::assertCount(3, $longer);
        self::assertSame('c', $longer->last()?->name);
        self::assertSame('b', $longer->without(0)->first()?->name);
        self::assertSame([$list->get(0)], $list->filter(static fn (Item $item): bool => $item->name === 'a')->toArray());
    }

    public function testListRejectsWrongItemsAndBadIndexes(): void
    {
        try {
            ItemList::fromIterable([new \stdClass()]);
            self::fail('fromIterable accepted a stdClass.');
        } catch (\TypeError $error) {
            self::assertStringContainsString('ItemList accepts only', $error->getMessage());
        }

        $this->expectException(\OutOfRangeException::class);
        $this->expectExceptionMessage('ItemList has no index 5; it has 0 items.');
        new ItemList()->get(5);
    }

    public function testMapWithStringKeys(): void
    {
        $map = new ItemMap()->with('x', new Item('first'))->with('y', new Item('second'));

        self::assertSame(['x', 'y'], $map->keys());
        self::assertSame('second', $map->get('y')->name);
        self::assertFalse($map->without('x')->has('x'));
    }

    public function testMapWithEnumKeys(): void
    {
        $paint = new PaintMap()->with(Color::Red, 3);

        self::assertSame(3, $paint->get(Color::Red));
        self::assertSame([Color::Red], $paint->keys());
        foreach ($paint as $key => $value) {
            self::assertSame(Color::Red, $key);
            self::assertSame(3, $value);
        }

        $this->expectException(\OutOfBoundsException::class);
        $paint->get(Color::Blue);
    }

    public function testResultHidesTheValueUntilChecked(): void
    {
        $store = new Store(new ItemList(), new ItemMap()->with('a', new Item('a')), new PaintMap());
        $found = $store->find('a');
        try {
            $found->value();
            self::fail('value() worked before isOk().');
        } catch (ResultNotChecked $error) {
            self::assertStringContainsString('ItemResult', $error->getMessage());
        }
        self::assertTrue($found->isOk());
        self::assertSame('a', $found->value()->name);

        $missing = $store->find('b');
        self::assertTrue($missing->isErr());
        self::assertSame(ItemError::Missing, $missing->error());

        $this->expectException(ResultNotChecked::class);
        $missing->value();
    }

    public function testResultErrorIsUnreachableOnOk(): void
    {
        $ok = ItemResult::ok(new Item('a'));
        self::assertFalse($ok->isErr());

        $this->expectException(ResultNotChecked::class);
        $ok->error();
    }
}
