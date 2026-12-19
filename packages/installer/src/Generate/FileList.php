<?php

declare(strict_types=1);

namespace Icphp\Installer\Generate;

/** Generated files by relative path, in the order they were added. */
final class FileList
{
    /** @var array<string, GeneratedFile> */
    private array $files = [];

    public function add(GeneratedFile $file): void
    {
        if (isset($this->files[$file->path])) {
            throw new \LogicException(sprintf('File "%s" is generated twice.', $file->path));
        }
        $this->files[$file->path] = $file;
    }

    public function has(string $path): bool
    {
        return isset($this->files[$path]);
    }

    public function get(string $path): GeneratedFile
    {
        return $this->files[$path] ?? throw new \OutOfBoundsException(sprintf('File "%s" was not generated.', $path));
    }

    /** @return list<string> */
    public function paths(): array
    {
        return array_keys($this->files);
    }

    /** @return list<GeneratedFile> */
    public function all(): array
    {
        return array_values($this->files);
    }
}
