<?php

declare(strict_types=1);

namespace Icphp\Client\Tests\Fixture\Shop;

use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;
use Icphp\Client\Tests\Fixture\Elsewhere;

#[Action('Not on REST, so not in the client.')]
#[Space('shop')]
#[Permission('shop.restock')]
#[Expose(Elsewhere::class)]
final readonly class Restock
{
    public function __invoke(): void
    {
    }
}
