<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Console;

use Icphp\Core\Check\FixHints;
use Icphp\Core\Console\Application;
use Icphp\Core\Console\BufferedOutput;
use Icphp\Core\Process\Process;
use Icphp\Core\StringList;
use Icphp\Core\Tests\Support\TempProject;
use PHPUnit\Framework\TestCase;

final class ApplicationTest extends TestCase
{
    private TempProject $project;

    private BufferedOutput $output;

    private BufferedOutput $errors;

    #[\Override]
    protected function setUp(): void
    {
        $this->project = new TempProject();
        $this->output = new BufferedOutput();
        $this->errors = new BufferedOutput();
        $this->project->write('src/Order.php', "<?php\n\nnamespace App;\n\nfinal class Order {}\n");
        $this->project->write('src/Orders.php', "<?php\n\nnamespace App;\n\nfinal class Orders { public function all(): OrderList {} }\n");
    }

    #[\Override]
    protected function tearDown(): void
    {
        $this->project->remove();
    }

    public function testCheckFailsUntilGenerateRuns(): void
    {
        self::assertSame(1, $this->console('check'));
        self::assertSame("stale   src/OrderList.php is missing\nRun `icphp-core generate` to update them.", $this->errors->text());

        self::assertSame(0, $this->console('generate'));
        self::assertSame('wrote   src/OrderList.php', $this->output->text());

        self::assertSame(0, $this->console('check'));
    }

    public function testGeneratorErrorsExitOne(): void
    {
        $this->project->write('src/Report.php', "<?php\n\nnamespace App;\n\nfinal class Report { public function all(): ThingList {} }\n");

        self::assertSame(1, $this->console('generate'));
        self::assertStringContainsString('missing source class App\Thing.', $this->errors->text());
    }

    public function testUsageAndUnknownInput(): void
    {
        self::assertSame(0, $this->console('help'));
        self::assertStringContainsString('Usage: icphp-core <command>', $this->output->text());
        self::assertSame(1, $this->console());
        self::assertSame(1, $this->console('deploy'));
        self::assertStringContainsString('Unknown command "deploy".', $this->errors->text());
        self::assertSame(1, $this->console('watch', '--interval=fast'));
        self::assertStringContainsString('--interval must be a number of milliseconds, got "fast".', $this->errors->text());
        self::assertSame(1, $this->console('warnings', '--verbose'));
        self::assertStringContainsString('Unknown option "--verbose".', $this->errors->text());
    }

    public function testWarningsTakeTheProjectsPhpstanBinary(): void
    {
        $this->project->write('phpstan.neon', "parameters:\n    paths: [src]\n");

        self::assertSame(1, $this->console('warnings', '--configuration=phpstan.neon', '--phpstan=.cli/vendor/bin/phpstan'));
        self::assertStringContainsString('needs PHPStan at ' . $this->project->root . '/.cli/vendor/bin/phpstan', $this->output->text());
    }

    public function testCheckJsonListsEveryProblemWithAFixHint(): void
    {
        $report = json_encode(['totals' => ['errors' => 0, 'file_errors' => 2], 'files' => [
            $this->project->root . '/src/Order.php' => ['errors' => 2, 'messages' => [
                ['message' => 'Class App\Order is not final.', 'line' => 5, 'identifier' => 'icphp.classNotFinal', 'tip' => null],
                ['message' => 'Parameter #1 $x expects int.', 'line' => 9, 'identifier' => 'argument.type', 'tip' => 'Cast it.'],
            ]],
        ], 'errors' => []], JSON_THROW_ON_ERROR);
        $this->project->write('phpstan.neon', "parameters:\n    paths: [src]\n");
        $this->project->write('fake-phpstan', "<?php\necho " . var_export($report, true) . ";\nexit(1);\n");

        self::assertSame(1, $this->console('check', '--format=json', '--phpstan=fake-phpstan'));
        $expected = json_encode(['ok' => false, 'count' => 3, 'diagnostics' => [
            ['rule' => 'icphp.staleGenerated', 'source' => 'generator', 'file' => 'src/OrderList.php', 'line' => null, 'message' => 'src/OrderList.php is missing', 'hint' => 'Run `icphp-core generate` (or `./<app> generate`) and commit the generated files; never edit them by hand.'],
            ['rule' => 'icphp.classNotFinal', 'source' => 'phpstan', 'file' => 'src/Order.php', 'line' => 5, 'message' => 'Class App\Order is not final.', 'hint' => FixHints::for('icphp.classNotFinal', null)],
            ['rule' => 'argument.type', 'source' => 'phpstan', 'file' => 'src/Order.php', 'line' => 9, 'message' => 'Parameter #1 $x expects int.', 'hint' => 'Cast it.'],
        ], 'errors' => []], JSON_THROW_ON_ERROR);
        self::assertJsonStringEqualsJsonString($expected, $this->output->text());
    }

    public function testCheckJsonIsCleanWhenNothingIsWrong(): void
    {
        $this->console('generate');
        $this->project->write('phpstan.neon', "parameters:\n    paths: [src]\n");
        $this->project->write('fake-phpstan', "<?php\necho '{\"totals\":{\"errors\":0,\"file_errors\":0},\"files\":[],\"errors\":[]}';\n");

        self::assertSame(0, $this->console('check', '--format=json', '--phpstan=fake-phpstan'));
        self::assertSame('{"ok":true,"count":0,"diagnostics":[],"errors":[]}', preg_replace('/\s+/', '', $this->output->text()));
    }

    public function testCheckJsonNeedsPhpstanAndAKnownFormat(): void
    {
        self::assertSame(1, $this->console('check', '--format=json'));
        self::assertStringContainsString('needs PHPStan at', $this->errors->text());
        self::assertSame(1, $this->console('check', '--format=yaml'));
        self::assertStringContainsString('--format must be "text" or "json"', $this->errors->text());
    }

    public function testCheckHookOnACleanFileIsSilentAndExitsZero(): void
    {
        $this->project->write('phpstan.neon', "parameters:\n    paths: [src]\n");
        $this->fakePhpstan('{"totals":{"errors":0,"file_errors":0},"files":[],"errors":[]}', 0);

        self::assertSame(0, $this->console('check', '--hook', '--phpstan=fake-phpstan', 'src/Order.php'));
        self::assertSame('', $this->output->text());
        self::assertSame('', $this->errors->text());
        self::assertSame(['src/Order.php'], $this->analysedFiles()->toArray());
    }

    public function testCheckHookOnABadFileExitsTwoWithTheRuleIdAndFix(): void
    {
        $this->project->write('phpstan.neon', "parameters:\n    paths: [src]\n");
        $report = json_encode(['totals' => ['errors' => 0, 'file_errors' => 1], 'files' => [
            $this->project->root . '/src/Order.php' => ['errors' => 1, 'messages' => [
                ['message' => 'Class App\Order is not final.', 'line' => 5, 'identifier' => 'icphp.classNotFinal', 'tip' => null],
            ]],
        ], 'errors' => []], JSON_THROW_ON_ERROR);
        $this->fakePhpstan($report, 1);

        self::assertSame(2, $this->console('check', '--hook', '--phpstan=fake-phpstan', $this->project->root . '/src/Order.php'));
        self::assertSame('', $this->output->text());
        self::assertSame(
            'src/Order.php:5 icphp.classNotFinal: Class App\Order is not final. Fix: ' . FixHints::for('icphp.classNotFinal', null),
            $this->errors->text(),
        );
        self::assertSame(['src/Order.php'], $this->analysedFiles()->toArray());
    }

    public function testCheckJsonWithFilesKeepsTheJsonShapeAndSkipsTheGeneratedScan(): void
    {
        $this->project->write('phpstan.neon', "parameters:\n    paths: [src]\n");
        $this->fakePhpstan('{"totals":{"errors":0,"file_errors":0},"files":[],"errors":[]}', 0);

        self::assertSame(0, $this->console('check', '--format=json', '--phpstan=fake-phpstan', 'src/Orders.php'));
        self::assertSame('{"ok":true,"count":0,"diagnostics":[],"errors":[]}', preg_replace('/\s+/', '', $this->output->text()));
    }

    public function testCheckedFilesMustBeFilesInsideTheProject(): void
    {
        $this->project->write('phpstan.neon', "parameters:\n    paths: [src]\n");
        $this->fakePhpstan('{"files":[],"errors":[]}', 0);
        $outside = $this->project->root . '-outside.php';
        file_put_contents($outside, '<?php');

        try {
            self::assertSame(1, $this->console('check', '--hook', '--phpstan=fake-phpstan', $outside));
            self::assertStringContainsString('is outside the project root', $this->errors->text());
            self::assertSame(1, $this->console('check', '--hook', '--phpstan=fake-phpstan', 'src/../../etc/passwd'));
            self::assertStringContainsString('is not a file in the project', $this->errors->text());
            self::assertSame(1, $this->console('check', '--hook', '--phpstan=fake-phpstan', 'src/Missing.php'));
            self::assertStringContainsString('"src/Missing.php" is not a file in the project', $this->errors->text());
            self::assertSame(1, $this->console('check', '--phpstan=fake-phpstan', 'src/Order.php'));
            self::assertStringContainsString('Checking files needs --format=json or --hook', $this->errors->text());
        } finally {
            unlink($outside);
        }
        self::assertTrue($this->analysedFiles()->isEmpty());
    }

    public function testTheBinaryRunsTheConsole(): void
    {
        $binary = dirname(__DIR__, 2) . '/bin/icphp-core';
        $result = Process::run($this->project->root, new StringList(PHP_BINARY, $binary, 'generate'));

        self::assertSame(0, $result->exitCode, $result->output());
        self::assertSame("wrote   src/OrderList.php
", $result->stdout);
    }

    private function fakePhpstan(string $report, int $exit): void
    {
        $this->project->write('fake-phpstan', "<?php\nfile_put_contents(__DIR__ . '/argv.json', json_encode(array_slice(\$argv, 1)));\necho " . var_export($report, true) . ";\nexit($exit);\n");
    }

    /** The files the fake PHPStan was asked to analyse, after its fixed options. */
    private function analysedFiles(): StringList
    {
        if (!$this->project->exists('argv.json')) {
            return new StringList();
        }
        $arguments = json_decode($this->project->read('argv.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($arguments);

        return StringList::fromIterable(array_filter($arguments, static fn (mixed $argument): bool => is_string($argument) && !str_starts_with($argument, '--') && $argument !== 'analyse'));
    }

    private function console(string ...$arguments): int
    {
        $this->output = new BufferedOutput();
        $this->errors = new BufferedOutput();

        return (new Application($this->project->root, $this->output, $this->errors))->run(new StringList(...$arguments));
    }
}
