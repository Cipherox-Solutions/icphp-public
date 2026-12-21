<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Fixture;

use Icphp\Infrastructure\Seeds\Attribute\Seed;
use Icphp\Infrastructure\Seeds\Seeder;

#[Seed('billing', 'sample-payments', context: 'sample')]
final readonly class SamplePayments implements Seeder
{
    public function __construct(private Journal $journal) {}

    #[\Override]
    public function run(): void
    {
        $this->journal->write('billing.sample-payments');
    }
}
