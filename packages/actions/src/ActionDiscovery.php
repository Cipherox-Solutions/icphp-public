<?php

declare(strict_types=1);

namespace Icphp\Actions;

use Icphp\Core\StringList;

/** Finds action classes in a PSR-4 directory by autoloading each file's class and reading its attributes. */
final readonly class ActionDiscovery
{
    public static function scan(string $directory, string $namespace): StringList
    {
        $root = realpath($directory);
        if ($root === false || !is_dir($root)) {
            throw new \InvalidArgumentException(sprintf('Action directory "%s" does not exist.', $directory));
        }
        $prefix = trim($namespace, '\\') . '\\';
        $classes = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }
            $relative = substr($file->getPathname(), strlen($root) + 1, -4);
            $class = $prefix . str_replace(['/', '\\'], '\\', $relative);
            if (preg_match('/^[A-Za-z_\\\\][A-Za-z0-9_\\\\]*$/', $class) === 1 && ActionReader::isAction($class)) {
                $classes[] = $class;
            }
        }
        sort($classes);

        return new StringList(...$classes);
    }
}
