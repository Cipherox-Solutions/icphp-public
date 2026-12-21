<?php

declare(strict_types=1);

namespace Fixture\GlobalState;

final class Counter
{
    private static int $count = 0; // error
    public const int LIMIT = 10;
    private int $local = 0;

    public function next(): int
    {
        global $config; // error
        static $calls = 0; // error
        $calls++;
        $this->local++;

        return $GLOBALS['count'] + self::LIMIT + $this->local; // error
    }

    public function autoloader(): mixed
    {
        return $GLOBALS['_composer_autoload_path'] ?? null;
    }
}

abstract class FixtureTestCase extends \PHPUnit\Framework\TestCase
{
    private static ?string $server = null;
}
