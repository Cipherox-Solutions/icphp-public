<?php

declare(strict_types=1);

namespace Icphp\Jobs\Tests\Fixture\Reports;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;
use Icphp\Jobs\Job;
use Icphp\Core\Attribute\Backoff;
use Icphp\Core\Attribute\Retry;

#[Action('Import that fails twice, then works.')]
#[Space('reports')]
#[Permission('reports.import')]
#[Expose(Job::class)]
#[Retry(times: 2, backoff: Backoff::Fixed, delaySeconds: 0)]
final readonly class FlakyImport
{
    public function __construct(private Ledger $ledger)
    {
    }

    public function __invoke(): string
    {
        $this->ledger->record('import');
        if ($this->ledger->count('import') < 3) {
            throw new \RuntimeException('Import source unavailable.');
        }

        return 'imported';
    }
}
