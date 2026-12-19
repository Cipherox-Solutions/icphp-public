<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests\Fixture\Invalid;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;

#[Action, Space('billing'), Permission('users.delete')]
final readonly class ForeignPermission
{
    public function __invoke(): bool
    {
        return true;
    }
}
