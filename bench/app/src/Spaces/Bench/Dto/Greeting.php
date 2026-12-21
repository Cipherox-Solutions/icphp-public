<?php

declare(strict_types=1);

namespace App\Spaces\Bench\Dto;

final readonly class Greeting
{
    public function __construct(public string $message, public int $workerMemory, public bool $opcache, public bool $jit) {}
}
