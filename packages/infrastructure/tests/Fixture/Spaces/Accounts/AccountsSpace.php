<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Fixture\Spaces\Accounts;

use Icphp\Core\Attribute\DependsOn;
use Icphp\Core\Attribute\SpaceManifest;

#[SpaceManifest('accounts')]
#[DependsOn('billing')]
final class AccountsSpace
{
}
