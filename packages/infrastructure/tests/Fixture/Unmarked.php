<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Fixture;

use Icphp\Infrastructure\Seeds\Seeder;

final readonly class Unmarked implements Seeder
{
    #[\Override]
    public function run(): void {}
}
