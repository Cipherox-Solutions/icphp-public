<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Fixtures\Spaces\Misnamed\Billing;

use Icphp\Core\Attribute\DependsOn;
use Icphp\Core\Attribute\SpaceManifest;

#[SpaceManifest('payments')]
final class BillingSpace
{
}
