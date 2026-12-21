<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Fixture;

use Icphp\Core\Attribute\Mutable;
use Icphp\Core\StringList;

/** Records which seeders ran, in order. */
#[Mutable]
final class Journal
{
    private StringList $entries;

    public function __construct()
    {
        $this->entries = new StringList();
    }

    public function entries(): StringList
    {
        return $this->entries;
    }

    public function write(string $entry): void
    {
        $this->entries = $this->entries->with($entry);
    }
}
