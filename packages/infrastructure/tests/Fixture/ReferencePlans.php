<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Fixture;

use Icphp\Infrastructure\Seeds\Attribute\Seed;
use Icphp\Infrastructure\Seeds\Seeder;

#[Seed('billing', 'reference-plans')]
final readonly class ReferencePlans implements Seeder
{
    public function __construct(private Journal $journal) {}

    #[\Override]
    public function run(): void
    {
        $this->journal->write('billing.reference-plans');
    }
}
