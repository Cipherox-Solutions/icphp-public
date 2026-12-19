<?php

declare(strict_types=1);

namespace Icphp\Installer\Tests\Tooling;

use Icphp\Installer\Tests\Support\Workspace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/** Runs the real tools on generated output. Tools that are not installed skip the test, never pass it. */
final class GeneratedProjectToolingTest extends TestCase
{
    private Workspace $workspace;

    protected function setUp(): void
    {
        $this->workspace = Workspace::create();
    }

    protected function tearDown(): void
    {
        $this->workspace->remove();
    }

    /** @return iterable<string, array{array<string, string|bool>}> */
    public static function kits(): iterable
    {
        yield 'mysql' => [['kit' => 'standard', 'database' => 'relational', 'engine' => 'mysql']];
        yield 'mariadb-cycle' => [['kit' => 'standard', 'database' => 'relational', 'orm' => 'cycle', 'engine' => 'mariadb']];
        yield 'sqlite-dbal' => [['kit' => 'standard', 'database' => 'relational', 'orm' => 'dbal', 'engine' => 'sqlite']];
        yield 'document' => [['kit' => 'standard', 'database' => 'document']];
        yield 'both' => [['kit' => 'standard', 'database' => 'both']];
        yield 'light' => [['kit' => 'light']];
        yield 'standard' => [['kit' => 'standard']];
        yield 'full' => [['kit' => 'full']];
    }

    /** @param array<string, string|bool> $options */
    #[Test]
    #[DataProvider('kits')]
    public function everyPhpFileLints(array $options): void
    {
        $this->workspace->newProject($options);

        foreach ($this->workspace->tree() as $file) {
            if (str_ends_with($file, '.php')) {
                $process = new Process([PHP_BINARY, '-l', $this->workspace->project() . '/' . $file]);
                $process->run();
                self::assertSame(0, $process->getExitCode(), json_encode($options) . ': ' . $file . "\n" . $process->getOutput() . $process->getErrorOutput());
            }
        }
    }

    /** @param array<string, string|bool> $options */
    #[Test]
    #[DataProvider('kits')]
    public function composerValidatesBothManifests(array $options): void
    {
        $composer = (new ExecutableFinder())->find('composer');
        if ($composer === null) {
            self::markTestSkipped('composer is not installed.');
        }
        $this->workspace->newProject($options);

        foreach (['', '.cli'] as $directory) {
            $process = new Process([$composer, 'validate', '--no-check-publish', '--no-check-lock', '--strict'], $this->workspace->project() . '/' . $directory);
            $process->run();
            self::assertSame(0, $process->getExitCode(), json_encode($options) . ' ' . $directory . "\n" . $process->getOutput() . $process->getErrorOutput());
        }
    }

    /** @param array<string, string|bool> $options */
    #[Test]
    #[DataProvider('kits')]
    public function dockerComposeConfigResolves(array $options): void
    {
        $docker = (new ExecutableFinder())->find('docker');
        if ($docker === null) {
            self::markTestSkipped('docker is not installed.');
        }
        $this->workspace->newProject($options);
        if (!$this->workspace->has('compose.yaml')) {
            self::assertSame('light', $options['kit']);

            return;
        }

        $process = new Process([$docker, 'compose', 'config', '--quiet'], $this->workspace->project());
        $process->run();
        self::assertSame(0, $process->getExitCode(), json_encode($options) . "\n" . $process->getOutput() . $process->getErrorOutput());
    }

    #[Test]
    public function shellScriptsParse(): void
    {
        $bash = (new ExecutableFinder())->find('bash');
        if ($bash === null) {
            self::markTestSkipped('bash is not installed.');
        }
        $this->workspace->newProject(['kit' => 'full']);

        foreach (['my-app', 'docker/app/entrypoint.sh'] as $script) {
            $process = new Process([$bash, '-n', $this->workspace->project() . '/' . $script]);
            $process->run();
            self::assertSame(0, $process->getExitCode(), $script . "\n" . $process->getErrorOutput());
        }
    }
}
