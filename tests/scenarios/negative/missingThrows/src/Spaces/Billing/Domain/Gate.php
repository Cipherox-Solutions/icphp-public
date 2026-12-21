<?php

declare(strict_types=1);

namespace App\Spaces\Billing\Domain;

final readonly class Gate
{
    public function open(int $code): int
    {
        if ($code < 0) {
            throw new \RuntimeException('Negative code.');
        }

        return $code;
    }
}
