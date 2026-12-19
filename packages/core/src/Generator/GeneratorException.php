<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

use Icphp\Core\IcphpException;
use Icphp\Core\StringList;

final class GeneratorException extends IcphpException
{
    public static function withProblems(StringList $problems): self
    {
        $lines = [];
        foreach ($problems as $problem) {
            $lines[] = '- ' . $problem;
        }

        return new self("The type generator found problems:\n" . implode("\n", $lines));
    }

    public static function because(string $problem, ?\Throwable $previous = null): self
    {
        return new self($problem, 0, $previous);
    }
}
