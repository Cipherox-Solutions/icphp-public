<?php

declare(strict_types=1);

namespace App\Spaces\Billing\Dto;

final class Note
{
    public function __construct(public string $text)
    {
    }
}
