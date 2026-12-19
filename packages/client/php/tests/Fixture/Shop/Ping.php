<?php

declare(strict_types=1);

namespace Icphp\Client\Tests\Fixture\Shop;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\PublicAccess;
use Icphp\Actions\Attribute\Space;
use Icphp\Rest\Rest;

#[Action]
#[Space('shop')]
#[PublicAccess]
#[Expose(Rest::class)]
final readonly class Ping
{
    public function __invoke(): void
    {
    }
}
