<?php

declare(strict_types=1);

namespace Icphp\Core\Check;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringList;

/** Resolves the files named on the command line to project-relative paths, refusing anything outside the project. */
final readonly class ProjectFiles
{
    public function __construct(private string $root)
    {
    }

    #[Throws(\InvalidArgumentException::class)]
    public function resolve(StringList $paths): StringList
    {
        $root = realpath($this->root);
        if ($root === false) {
            throw new \InvalidArgumentException(sprintf('Project root %s does not exist.', $this->root));
        }
        $root = str_replace('\\', '/', $root);
        $files = new StringList();
        foreach ($paths as $path) {
            $absolute = $this->isAbsolute($path) ? $path : $this->root . '/' . $path;
            $real = realpath($absolute);
            if ($real === false || !is_file($real)) {
                throw new \InvalidArgumentException(sprintf('"%s" is not a file in the project.', $path));
            }
            $real = str_replace('\\', '/', $real);
            if (!str_starts_with($real, $root . '/')) {
                throw new \InvalidArgumentException(sprintf('"%s" is outside the project root %s.', $path, $root));
            }
            $files = $files->with(substr($real, strlen($root) + 1));
        }

        return $files;
    }

    private function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/') || str_starts_with($path, '\\') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;
    }
}
