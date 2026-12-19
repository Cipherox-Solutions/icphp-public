<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Support;

/** A throwaway project folder under the system temp directory. */
final class TempProject
{
    public readonly string $root;

    public function __construct()
    {
        $root = sys_get_temp_dir() . '/icphp-test-' . bin2hex(random_bytes(6));
        if (!mkdir($root, 0o777, true)) {
            throw new \RuntimeException(sprintf('Cannot create %s.', $root));
        }
        $real = realpath($root);
        $this->root = str_replace('\\', '/', $real === false ? $root : $real);
    }

    public function write(string $relative, string $content): string
    {
        $path = $this->path($relative);
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0o777, true)) {
            throw new \RuntimeException(sprintf('Cannot create %s.', $directory));
        }
        if (file_put_contents($path, $content) === false) {
            throw new \RuntimeException(sprintf('Cannot write %s.', $path));
        }

        return $path;
    }

    public function read(string $relative): string
    {
        $content = file_get_contents($this->path($relative));
        if ($content === false) {
            throw new \RuntimeException(sprintf('Cannot read %s.', $relative));
        }

        return $content;
    }

    public function exists(string $relative): bool
    {
        return is_file($this->path($relative));
    }

    public function path(string $relative): string
    {
        return $this->root . '/' . $relative;
    }

    public function remove(): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            if (!$item instanceof \SplFileInfo) {
                continue;
            }
            $removed = $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
            if (!$removed) {
                throw new \RuntimeException(sprintf('Cannot remove %s.', $item->getPathname()));
            }
        }
        if (!rmdir($this->root)) {
            throw new \RuntimeException(sprintf('Cannot remove %s.', $this->root));
        }
    }
}
