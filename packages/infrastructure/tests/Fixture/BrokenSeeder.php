<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Fixture;

use Icphp\Infrastructure\Seeds\Attribute\Seed;
use Icphp\Infrastructure\Seeds\Seeder;

#[Seed('billing', 'broken')]
final readonly class BrokenSeeder implements Seeder
{
    #[\Override]
    public function run(): void
    {
        throw new \RuntimeException('the plans table is missing');
    }
}
