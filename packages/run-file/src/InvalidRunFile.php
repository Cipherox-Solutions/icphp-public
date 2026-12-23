<?php

declare(strict_types=1);

namespace Icphp\RunFile;

/** The run file cannot be read or does not fit the format; every problem found is listed, nothing ran. */
final class InvalidRunFile extends \RuntimeException
{
    public function __construct(public readonly ProblemList $problems, ?\Throwable $previous = null)
    {
        $lines = [];
        foreach ($problems as $problem) {
            $lines[] = ($problem->path === '' ? '' : $problem->path . ': ') . $problem->message;
        }
        parent::__construct("The run file is not valid:\n" . implode("\n", $lines), 0, $previous);
    }

    public static function at(string $path, string $message, ?\Throwable $previous = null): self
    {
        return new self(new ProblemList(new Problem($path, $message)), $previous);
    }
}
