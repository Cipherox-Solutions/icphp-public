<?php

declare(strict_types=1);

namespace Icphp\Client\Tests\Fixture\Shop;

final readonly class Customer
{
    public function __construct(public string $name, public string $email)
    {
    }
}
