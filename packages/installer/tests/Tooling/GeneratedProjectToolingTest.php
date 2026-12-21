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

    /**
     * The preset bans ternaries (ergebnis.noTernary) in src/, so generated code there must not use them either,
     * or `check` fails on a fresh project.
     *
     * @param array<string, string|bool> $options
     */
    #[Test]
    #[DataProvider('kitsWithEveryStore')]
    public function appSourcesUseNoTernary(array $options): void
    {
        $this->workspace->newProject($options);
        // A `?` right after an expression is a ternary; a nullable parameter (`#[Attr] ?Type $x`) is not.
        $expressionEnds = [T_VARIABLE, T_STRING, T_CONSTANT_ENCAPSED_STRING, T_LNUMBER, T_DNUMBER, ')', ']'];
        $names = [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED];

        foreach ($this->workspace->tree() as $file) {
            if (!str_starts_with($file, 'src/') || !str_ends_with($file, '.php')) {
                continue;
            }
            $tokens = array_values(array_filter(
                \PhpToken::tokenize($this->workspace->read($file)),
                static fn (\PhpToken $token): bool => !$token->isIgnorable(),
            ));
            foreach ($tokens as $i => $token) {
                if ($token->text !== '?' || $i === 0 || !$tokens[$i - 1]->is($expressionEnds)) {
                    continue;
                }
                $nullableParameter = ($tokens[$i + 1] ?? null)?->is($names) === true && ($tokens[$i + 2] ?? null)?->is(T_VARIABLE) === true;
                if (!$nullableParameter) {
                    self::fail(sprintf('%s: ternary in %s on line %d', json_encode($options), $file, $token->line));
                }
            }
        }
        $this->addToAssertionCount(1);
    }

    /** @return iterable<string, array{array<string, string|bool>}> */
    public static function kitsWithEveryStore(): iterable
    {
        yield from self::kits();
        yield 'full-cycle' => [['kit' => 'full', 'orm' => 'cycle', 'engine' => 'mysql']];
        yield 'full-dbal-both' => [['kit' => 'full', 'database' => 'both', 'orm' => 'dbal']];
        yield 'full-document' => [['kit' => 'full', 'database' => 'document']];
        yield 'fpm-database-jobs' => [['kit' => 'custom', 'runtime' => 'fpm', 'jobs' => 'database', 'database' => 'relational', 'orm' => 'dbal', 'docker' => true, 'app-cli' => true, 'actions' => true, 'ui' => true]];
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
