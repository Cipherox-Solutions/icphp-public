<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests\Fixture\Invalid;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\PublicAccess;

#[Action, PublicAccess]
final readonly class NoSpace
{
    public function __invoke(): bool
    {
        return true;
    }
}
