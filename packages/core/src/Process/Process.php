<?php

declare(strict_types=1);

namespace Icphp\Core\Process;

use Icphp\Core\StringList;

/** Runs a command without a shell and captures its output. */
final readonly class Process
{
    public static function run(string $workingDirectory, StringList $command): ProcessResult
    {
        $process = proc_open(
            $command->toArray(),
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $workingDirectory,
        );
        if (!is_resource($process)) {
            throw new \RuntimeException(sprintf('Cannot start "%s".', implode(' ', $command->toArray())));
        }
        $stdoutPipe = $pipes[1] ?? throw new \LogicException('proc_open returned no stdout pipe.');
        $stderrPipe = $pipes[2] ?? throw new \LogicException('proc_open returned no stderr pipe.');
        $stdout = stream_get_contents($stdoutPipe);
        $stderr = stream_get_contents($stderrPipe);
        fclose($stdoutPipe);
        fclose($stderrPipe);

        return new ProcessResult(proc_close($process), $stdout === false ? '' : $stdout, $stderr === false ? '' : $stderr);
    }
}
