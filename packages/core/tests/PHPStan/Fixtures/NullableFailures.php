<?php

declare(strict_types=1);

namespace Fixture\NullableFailures;

final class Files
{
    public function read(string $path): ?string
    {
        $contents = file_get_contents($path);
        if ($contents === false) { // error
            return null;
        }

        return $contents;
    }

    public function position(string $haystack): ?int
    {
        $position = strpos($haystack, 'x');
        if (false === $position || $haystack === '') { // error
            return null;
        }

        return $position;
    }

    public function negate(string $path): ?int
    {
        $size = filesize($path);
        if (!$size) { // error
            return null;
        }

        return $size;
    }

    public function find(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }
        if (!$this->exists($name)) {
            return null;
        }

        return $name;
    }

    public function plain(string $path): ?string
    {
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new \RuntimeException('Cannot read ' . $path);
        }

        return $contents === '' ? null : $contents;
    }

    private function exists(string $name): bool
    {
        return $name !== '';
    }
}
