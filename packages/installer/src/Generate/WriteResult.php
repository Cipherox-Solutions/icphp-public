<?php

declare(strict_types=1);

namespace Icphp\Installer\Generate;

final readonly class WriteResult
{
    public function __construct(public string $path, public WriteStatus $status) {}
}
