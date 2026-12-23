<?php

declare(strict_types=1);

namespace Icphp\RunFile;

use Icphp\Core\Attribute\Throws;

enum RunFileFormat
{
    case Yaml;
    case Json;

    #[Throws(InvalidRunFile::class)]
    public static function of(string $path): self
    {
        return match (strtolower(pathinfo($path, \PATHINFO_EXTENSION))) {
            'yaml', 'yml' => self::Yaml,
            'json' => self::Json,
            default => throw InvalidRunFile::at('', sprintf('%s: a run file ends in .yaml, .yml or .json.', $path)),
        };
    }
}
