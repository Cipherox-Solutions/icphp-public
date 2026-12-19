<?php

declare(strict_types=1);

namespace Icphp\Installer\Generate;

/** One file the installer may write: where, from which stub, and when. */
final readonly class FileSpec
{
    public function __construct(
        public string $target,
        public ?string $stub,
        public string $when = 'always',
        public FileKind $kind = FileKind::Managed,
        public bool $executable = false,
        /** Copied as it is: the stub holds `{{ }}` or other text that is not the installer's. */
        public bool $raw = false,
    ) {}
}
