<?php

declare(strict_types=1);

namespace App\Spaces\Catalog\Actions;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;
use Icphp\Core\Attribute\Schedule;
use Icphp\Jobs\Job;

/** Runs every minute from the scheduler; the worker's "Job catalog.reindex-catalog done" line is the proof. */
#[Action('Rebuild the catalog index.')]
#[Space('catalog')]
#[Permission('catalog.reindex')]
#[Schedule('* * * * *')]
#[Expose(Job::class)]
final readonly class ReindexCatalog
{
    public function __invoke(): int
    {
        return 1;
    }
}
