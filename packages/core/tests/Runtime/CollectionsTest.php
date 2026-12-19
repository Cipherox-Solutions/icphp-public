<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Runtime;

use Icphp\Core\BoolList;
use Icphp\Core\FloatList;
use Icphp\Core\IntList;
use Icphp\Core\IntMap;
use Icphp\Core\StringList;
use Icphp\Core\StringMap;
use PHPUnit\Framework\TestCase;

final class CollectionsTest extends TestCase
{
    public function testScalarListsCheckTheirItems(): void
    {
        self::assertSame([1, 2], IntList::fromIterable([1, 2])->toArray());
        self::assertSame([1.0, 2.5], FloatList::fromIterable([1, 2.5])->toArray());
        self::assertSame([true], BoolList::fromIterable([true])->toArray());
        self::assertTrue(StringList::fromIterable(['a', 'b'])->contains('b'));

        $this->expectException(\TypeError::class);
        $this->expectExceptionMessage('IntList accepts only int, got string.');
        IntList::fromIterable(['1']);
    }

    public function testListsAreImmutable(): void
    {
        $names = new StringList('a');
        $more = $names->withAll(new StringList('b', 'c'));

        self::assertSame(['a'], $names->toArray());
        self::assertSame(['a', 'b', 'c'], $more->toArray());
        self::assertSame(['a', 'c'], $more->without(1)->toArray());
        self::assertTrue((new StringList())->isEmpty());
        self::assertNull((new StringList())->first());
    }

    public function testScalarMaps(): void
    {
        $ages = StringMap::fromIterable(['ann' => 'x'])->with('bob', 'y');
        self::assertSame(['ann' => 'x', 'bob' => 'y'], $ages->toArray());
        self::assertSame('fallback', $ages->get('cid', 'fallback'));

        $counts = (new IntMap())->with('a', 1)->with('b', 2);
        self::assertSame(['a', 'b'], $counts->keys());
        self::assertSame([1, 2], $counts->values());
        self::assertSame(3, array_sum(iterator_to_array($counts, true)));

        $this->expectException(\OutOfBoundsException::class);
        $counts->get('missing');
    }

    public function testMapsRejectWrongValues(): void
    {
        $this->expectException(\TypeError::class);
        IntMap::fromIterable(['a' => 'one']);
    }
}
