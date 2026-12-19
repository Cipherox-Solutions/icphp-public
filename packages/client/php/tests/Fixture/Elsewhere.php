<?php

declare(strict_types=1);

namespace Icphp\Client\Tests\Fixture;

use Icphp\Actions\Surface;

final readonly class Elsewhere implements Surface
{
    #[\Override]
    public static function id(): string
    {
        return 'elsewhere';
    }
}
