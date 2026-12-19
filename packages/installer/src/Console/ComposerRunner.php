<?php

declare(strict_types=1);

namespace Icphp\Installer\Console;

use Symfony\Component\Process\Process;

/** Runs `composer install` and the first type generation in a freshly written project. */
final readonly class ComposerRunner
{
    public function __construct(private \Closure $log) {}

    public function installAndGenerate(string $directory): void
    {
        $this->run(['composer', 'install', '--no-interaction', '--working-dir=.cli'], $directory);
        $this->run(['composer', 'install', '--no-interaction'], $directory);
        $this->run([PHP_BINARY, '.cli/console', 'generate'], $directory);
    }

    /** @param list<string> $command */
    private function run(array $command, string $directory): void
    {
        ($this->log)(sprintf('$ %s', implode(' ', $command)));
        $process = new Process($command, $directory, timeout: null);
        $process->run(function (string $type, string $buffer): void {
            ($this->log)(rtrim($buffer));
        });
        if (!$process->isSuccessful()) {
            throw new \RuntimeException(sprintf('"%s" failed with exit code %d.', implode(' ', $command), $process->getExitCode() ?? -1));
        }
    }
}
