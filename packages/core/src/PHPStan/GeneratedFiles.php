<?php

declare(strict_types=1);

namespace Icphp\Core\PHPStan;

use Icphp\Core\Generator\GeneratedFile;

/** Tells the rules which analysed files the generator wrote; those may use docblock types and arrays. */
final class GeneratedFiles
{
    private FileFlagMap $known;

    public function __construct()
    {
        $this->known = new FileFlagMap();
    }

    public function contains(string $file): bool
    {
        if (!$this->known->has($file)) {
            $this->known = $this->known->with($file, is_file($file) && GeneratedFile::isGenerated($file));
        }

        return $this->known->get($file);
    }
}
