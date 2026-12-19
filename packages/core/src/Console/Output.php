<?php

declare(strict_types=1);

namespace Icphp\Core\Console;

interface Output
{
    public function line(string $text): void;
}
