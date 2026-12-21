<?php

declare(strict_types=1);

namespace App\Spaces\Bench;

use Icphp\Core\Attribute\DependsOn;
use Icphp\Core\Attribute\SpaceManifest;

/** Benchmark-only actions, added to the generated app by bench/Dockerfile. */
#[SpaceManifest('bench')]
#[DependsOn('billing')]
final class BenchSpace {}
