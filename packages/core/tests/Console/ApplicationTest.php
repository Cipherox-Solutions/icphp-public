<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Console;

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

    public function testTheBinaryRunsTheConsole(): void
    {
        $binary = dirname(__DIR__, 2) . '/bin/icphp-core';
        $result = Process::run($this->project->root, new StringList(PHP_BINARY, $binary, 'generate'));

        self::assertSame(0, $result->exitCode, $result->output());
        self::assertSame("wrote   src/OrderList.php
", $result->stdout);
    }

    private function console(string ...$arguments): int
    {
        $this->output = new BufferedOutput();
        $this->errors = new BufferedOutput();

        return (new Application($this->project->root, $this->output, $this->errors))->run(new StringList(...$arguments));
    }
}
