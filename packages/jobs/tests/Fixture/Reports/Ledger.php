<?php

declare(strict_types=1);

namespace Icphp\Jobs\Tests\Fixture\Reports;

use Icphp\Core\StringList;

/** Test-only record of what the fixture actions did. */
final class Ledger
{
    private StringList $entries;

    public function __construct()
    {
        $this->entries = new StringList();
    }

    public function record(string $entry): void
    {
        $this->entries = $this->entries->with($entry);
    }

    public function entries(): StringList
    {
        return $this->entries;
    }

    public function count(string $entry): int
    {
        return count(array_keys($this->entries->toArray(), $entry, true));
    }
}
