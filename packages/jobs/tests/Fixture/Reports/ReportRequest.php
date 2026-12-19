<?php

declare(strict_types=1);

namespace Icphp\Jobs\Tests\Fixture\Reports;

final readonly class ReportRequest
{
    public function __construct(public string $name)
    {
    }
}
