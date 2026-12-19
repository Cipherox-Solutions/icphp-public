<?php

declare(strict_types=1);

namespace Icphp\Jobs\Tests\Fixture\Reports;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;
use Icphp\Jobs\Job;
use Icphp\Core\Attribute\Schedule;

#[Action('Clean up old reports.')]
#[Space('reports')]
#[Permission('reports.cleanup')]
#[Expose(Job::class)]
#[Schedule('0 3 * * *')]
final readonly class NightlyCleanup
{
    public function __construct(private Ledger $ledger)
    {
    }

    public function __invoke(): string
    {
        $this->ledger->record('cleanup');

        return 'clean';
    }
}
