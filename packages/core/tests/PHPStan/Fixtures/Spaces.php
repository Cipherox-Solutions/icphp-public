<?php

declare(strict_types=1);

namespace Fixture\Surfaces\Http
{
    final class Controller
    {
    }
}

namespace Fixture\Spaces\Billing
{
    use Fixture\Surfaces\Http\Controller;

    final class Invoices
    {
        public function __construct(private Controller $controller)
        {
        }

        public function other(): \Fixture\Spaces\Shared\Clock
        {
            return new \Fixture\Spaces\Shared\Clock();
        }
    }
}

namespace Fixture\Spaces\Shared
{
    final class Clock
    {
    }
}

namespace Fixture\Surfaces\Cli
{
    use Fixture\Spaces\Billing\Invoices;

    final class Command
    {
        public function __construct(public Invoices $invoices)
        {
        }
    }
}
