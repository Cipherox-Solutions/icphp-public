<?php

declare(strict_types=1);

namespace App\Spaces\Billing\Domain;

final readonly class Lookup
{
    public function find(int $id): int|false
    {
        if ($id < 1) {
            return false;
        }

        return $id;
    }
}
