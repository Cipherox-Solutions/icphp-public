<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Fixtures\Spaces\Valid\Archive;

use Icphp\Core\Attribute\DependsOn;
use Icphp\Core\Attribute\SpaceManifest;

#[SpaceManifest('archive')]
#[DependsOn('billing')]
final class ArchiveSpace
{
}
