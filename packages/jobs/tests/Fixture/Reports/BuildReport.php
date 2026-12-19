<?php

declare(strict_types=1);

namespace Icphp\Jobs\Tests\Fixture\Reports;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;
use Icphp\Jobs\Job;
use Icphp\Core\Attribute\Queue;

#[Action('Build a report.')]
#[Space('reports')]
#[Permission('reports.build')]
#[Expose(Job::class)]
#[Queue('reports')]
final readonly class BuildReport
{
    public function __construct(private Ledger $ledger)
    {
    }

    public function __invoke(ReportRequest $request): string
    {
        $this->ledger->record('built:' . $request->name);

        return $request->name;
    }
}
