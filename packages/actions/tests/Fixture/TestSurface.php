<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests\Fixture;

use Icphp\Actions\Surface;

final readonly class TestSurface implements Surface
{
    #[\Override]
    public static function id(): string
    {
        return 'test';
    }
}
