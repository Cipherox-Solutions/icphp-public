<?php

declare(strict_types=1);

namespace Icphp\Installer\Generate;

final readonly class GeneratedFile
{
    public function __construct(
        public string $path,
        public string $content,
        public FileKind $kind,
        public bool $executable = false,
    ) {}
}
