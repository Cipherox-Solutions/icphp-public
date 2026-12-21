<?php

declare(strict_types=1);

namespace Icphp\Core\Warnings;

use Icphp\Core\Console\Output;
use Icphp\Core\PHPStan\Rules\DiscardedResultRule;
use Icphp\Core\PHPStan\Rules\FailureReturnRule;
use Icphp\Core\PHPStan\Rules\NullableFailureRule;
use Icphp\Core\PHPStan\Rules\ServiceStateRule;
use Icphp\Core\PHPStan\Rules\TupleReturnRule;
use Icphp\Core\PHPStan\Rules\UnmappedInputRule;
use Icphp\Core\Process\Process;
use Icphp\Core\StringList;

/**
 * The advisory PHPStan pass: runs the project's config plus warnings.neon and prints only the warnings.
 * It returns 0 whatever it finds; 1 only when PHPStan itself cannot run.
 */
final readonly class WarningsPass
{
    private const array IDENTIFIERS = [
        FailureReturnRule::IDENTIFIER,
        DiscardedResultRule::IDENTIFIER,
        TupleReturnRule::IDENTIFIER,
        UnmappedInputRule::IDENTIFIER,
        NullableFailureRule::IDENTIFIER,
        ServiceStateRule::IDENTIFIER,
    ];

    public function __construct(
        private string $root,
        private string $configuration = 'phpstan.neon',
        private ?string $phpstanBinary = null,
    ) {
    }

    public function run(Output $output): int
    {
        $phpstan = $this->phpstanBinary ?? $this->root . '/vendor/bin/phpstan';
        $projectConfig = $this->root . '/' . $this->configuration;
        if (!is_file($phpstan)) {
            $output->line(sprintf('The warnings pass needs PHPStan at %s: composer require --dev phpstan/phpstan', $phpstan));

            return 1;
        }
        if (!is_file($projectConfig)) {
            $output->line(sprintf('No PHPStan config at %s.', $projectConfig));

            return 1;
        }
        $configFile = $this->writeConfig($projectConfig);
        try {
            $result = Process::run($this->root, new StringList(
                PHP_BINARY,
                $phpstan,
                'analyse',
                '--configuration=' . $configFile,
                '--error-format=json',
                '--no-progress',
                '--memory-limit=1G',
            ));
        } finally {
            unlink($configFile);
        }

        return $this->report($result->exitCode, $result->stdout, $result->stderr, $output);
    }

    private function writeConfig(string $projectConfig): string
    {
        $warnings = str_replace('\\', '/', dirname(__DIR__, 2) . '/warnings.neon');
        $includes = [str_replace('\\', '/', (string) realpath($projectConfig))];
        $existing = file_get_contents($projectConfig);
        if ($existing === false || !str_contains($existing, 'warnings.neon')) {
            $includes[] = $warnings;
        }
        $neon = "includes:\n";
        foreach ($includes as $include) {
            $neon .= sprintf("    - '%s'\n", $include);
        }
        $file = tempnam(sys_get_temp_dir(), 'icphp-warnings-');
        if ($file === false) {
            throw new \RuntimeException('Cannot create a temporary PHPStan config.');
        }
        $neonFile = $file . '.neon';
        if (!rename($file, $neonFile) || file_put_contents($neonFile, $neon) === false) {
            throw new \RuntimeException('Cannot write a temporary PHPStan config.');
        }

        return $neonFile;
    }

    private function report(int $exitCode, string $json, string $stderr, Output $output): int
    {
        $decoded = json_decode($json, true);
        if (!in_array($exitCode, [0, 1], true) || !is_array($decoded) || !is_array($decoded['files'] ?? null)
            || (is_array($decoded['errors'] ?? null) && $decoded['errors'] !== [])) {
            $output->line("PHPStan could not run the warnings pass:\n" . trim($stderr . "\n" . $json));

            return 1;
        }
        $count = 0;
        foreach ($decoded['files'] as $file => $fileResult) {
            foreach (is_array($fileResult) && is_array($fileResult['messages'] ?? null) ? $fileResult['messages'] : [] as $message) {
                if (!is_array($message) || !in_array($message['identifier'] ?? null, self::IDENTIFIERS, true)) {
                    continue;
                }
                ++$count;
                $output->line(sprintf(
                    'warning %s:%s %s [%s]',
                    $this->relative((string) $file),
                    is_int($message['line'] ?? null) ? $message['line'] : '?',
                    is_string($message['message'] ?? null) ? $message['message'] : '',
                    is_string($message['identifier']) ? $message['identifier'] : '',
                ));
            }
        }
        $output->line($count === 0 ? 'No warnings.' : sprintf('%d warning%s (advisory: the build does not fail on these).', $count, $count === 1 ? '' : 's'));

        return 0;
    }

    private function relative(string $file): string
    {
        $root = str_replace('\\', '/', (string) realpath($this->root)) . '/';
        $file = str_replace('\\', '/', $file);

        return str_starts_with($file, $root) ? substr($file, strlen($root)) : $file;
    }
}
