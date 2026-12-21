<?php

declare(strict_types=1);

namespace App\Spaces\Catalog;

use Icphp\Core\Attribute\DependsOn;
use Icphp\Core\Attribute\SpaceManifest;

#[SpaceManifest('catalog')]
#[DependsOn('billing')]
final class CatalogSpace {}
