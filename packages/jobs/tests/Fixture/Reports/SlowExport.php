<?php

declare(strict_types=1);

namespace Icphp\Jobs\Tests\Fixture\Reports;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;
use Icphp\Jobs\Job;
use Icphp\Core\Attribute\Timeout;

#[Action('Export that runs past its timeout.')]
#[Space('reports')]
#[Permission('reports.export')]
#[Expose(Job::class)]
#[Timeout(seconds: 1)]
final readonly class SlowExport
{
    public function __invoke(): string
    {
        sleep(5);

        return 'late';
    }
}
