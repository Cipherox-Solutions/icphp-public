<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Fixtures\Spaces\Valid\Billing;

use Icphp\Core\Attribute\DependsOn;
use Icphp\Core\Attribute\SpaceManifest;

#[SpaceManifest('billing')]
#[DependsOn('accounts')]
final class BillingSpace
{
}
