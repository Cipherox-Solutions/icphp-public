<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Fixture;

use Icphp\Infrastructure\Seeds\Attribute\Seed;
use Icphp\Infrastructure\Seeds\Seeder;

#[Seed('accounts', 'demo', context: 'demo')]
final readonly class DemoAccounts implements Seeder
{
    public function __construct(private Journal $journal) {}

    #[\Override]
    public function run(): void
    {
        $this->journal->write('accounts.demo');
    }
}
