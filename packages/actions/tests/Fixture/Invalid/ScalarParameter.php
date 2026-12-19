<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests\Fixture\Invalid;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\PublicAccess;
use Icphp\Actions\Attribute\Space;

#[Action, Space('billing'), PublicAccess]
final readonly class ScalarParameter
{
    public function __invoke(int $id): int
    {
        return $id;
    }
}
