<?php

declare(strict_types=1);

namespace App\Spaces\Billing\Domain;

final readonly class Label
{
    /**
     * @param string $text
     */
    public function __construct(public string $text)
    {
    }
}
