<?php

declare(strict_types=1);

namespace Icphp\Client\Tests\Fixture\Other;

final readonly class Product
{
    public function __construct(public string $name, public string $email)
    {
    }
}
