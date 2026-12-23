<?php

declare(strict_types=1);

namespace Icphp\Core\Check;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\Process\Process;
use Icphp\Core\StringList;

/** Runs PHPStan with its JSON error format and reads the result; given files, it analyses just those. */
final readonly class PhpstanRunner
{
    public function __construct(private string $root, private string $configuration, private string $binary)
    {
    }

    #[Throws(PhpstanFailed::class)]
    public function run(StringList $files = new StringList()): PhpstanResult
    {
        if (!is_file($this->binary)) {
            throw new PhpstanFailed(sprintf('The check needs PHPStan at %s: composer require --dev phpstan/phpstan', $this->binary));
        }
        if (!is_file($this->root . '/' . $this->configuration)) {
            throw new PhpstanFailed(sprintf('No PHPStan config at %s/%s.', $this->root, $this->configuration));
        }
        $result = Process::run($this->root, new StringList(
            PHP_BINARY,
            $this->binary,
            'analyse',
            '--configuration=' . $this->configuration,
            '--error-format=json',
            '--no-progress',
            '--memory-limit=1G',
            ...$files,
        ));
        if (!in_array($result->exitCode, [0, 1], true)) {
            throw new PhpstanFailed("PHPStan could not run:\n" . $result->output());
        }

        return $this->parse($result->stdout, $result->stderr);
    }

    #[Throws(PhpstanFailed::class)]
    private function parse(string $json, string $stderr): PhpstanResult
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded) || !is_array($decoded['files'] ?? null)) {
            throw new PhpstanFailed("PHPStan printed no readable report:\n" . trim($stderr . "\n" . $json));
        }
        $findings = new PhpstanFindingList();
        foreach ($decoded['files'] as $file => $fileResult) {
            $messages = is_array($fileResult) && is_array($fileResult['messages'] ?? null) ? $fileResult['messages'] : [];
            foreach ($messages as $message) {
                if (!is_array($message)) {
                    continue;
                }
                $findings = $findings->with(new PhpstanFinding(
                    is_string($message['identifier'] ?? null) ? $message['identifier'] : '',
                    $this->relative((string) $file),
                    is_int($message['line'] ?? null) ? $message['line'] : null,
                    is_string($message['message'] ?? null) ? $message['message'] : '',
                    is_string($message['tip'] ?? null) ? $message['tip'] : null,
                ));
            }
        }
        $general = new StringList();
        foreach (is_array($decoded['errors'] ?? null) ? $decoded['errors'] : [] as $error) {
            $general = $general->with(is_string($error) ? $error : 'PHPStan reported an error.');
        }

        return new PhpstanResult($findings, $general);
    }

    private function relative(string $file): string
    {
        $root = str_replace('\\', '/', (string) realpath($this->root)) . '/';
        $file = str_replace('\\', '/', $file);

        return str_starts_with($file, $root) ? substr($file, strlen($root)) : $file;
    }
}
