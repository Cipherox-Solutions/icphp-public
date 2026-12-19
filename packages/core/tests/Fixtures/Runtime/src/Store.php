<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Fixtures\Runtime;

/** Names every generated type of the fixture so the generator writes them. */
final readonly class Store
{
    public function __construct(
        public ItemList $items,
        public ItemMap $byName,
        public PaintMap $paint,
    ) {
    }

    public function find(string $name): ItemResult
    {
        return $this->byName->has($name) ? ItemResult::ok($this->byName->get($name)) : ItemResult::err(ItemError::Missing);
    }
}
