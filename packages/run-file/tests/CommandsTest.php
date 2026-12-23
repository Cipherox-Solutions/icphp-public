<?php

declare(strict_types=1);

namespace Icphp\RunFile\Tests;

use Icphp\Actions\Caller;
use Icphp\Actions\GrantedCaller;
use Icphp\RunFile\Console\RunCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class CommandsTest extends TestCase
{
    private string $file = '';

    #[\Override]
    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir() . '/icphp-run-file-' . bin2hex(random_bytes(4)) . '.yaml';
        file_put_contents($this->file, <<<'YAML'
            vars:
              amount: 300
            steps:
              - name: Refund
                action: billing.refund-payment
                input: {paymentId: 1, amountCents: "${amount}"}
            YAML);
    }

    #[\Override]
    protected function tearDown(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    public function testRunsAFile(): void
    {
        $tester = self::tester(Apps::admin(), 'file:run');

        self::assertSame(0, $tester->execute(['file' => $this->file, '--var' => ['amount=250']]));
        self::assertJsonStringEqualsJsonString(<<<'JSON'
            {"ok": true, "steps": [{"path": "steps[0]", "name": "Refund", "action": "billing.refund-payment", "status": "ran",
              "outcome": {"ok": true, "status": 200, "value": {"paymentId": 1, "refundedCents": 250, "state": "done"},
                "effects": [{"type": "toast", "message": "Refunded.", "level": "info"}]}}]}
            JSON, $tester->getDisplay());
    }

    public function testPlans(): void
    {
        $tester = self::tester(Apps::admin(), 'file:run');

        self::assertSame(0, $tester->execute(['file' => $this->file, '--plan' => true]));
        self::assertStringContainsString('"state": "pending"', $tester->getDisplay());
    }

    public function testRunsOnARemoteAppWithTheTokenFromTheEnvironment(): void
    {
        $tester = self::tester(GrantedCaller::anonymous(), 'file:run');
        putenv(RunCommand::TOKEN_VARIABLE . '=' . Apps::TOKEN);
        try {
            self::assertSame(0, $tester->execute(['file' => $this->file, '--remote' => 'http://app.test', '--prefix' => '/rest']));
        } finally {
            putenv(RunCommand::TOKEN_VARIABLE);
        }
        self::assertStringContainsString('"refundedCents": 300', $tester->getDisplay());
    }

    public function testFailsWithTheProblemsAndRunsNothing(): void
    {
        $tester = self::tester(Apps::admin(), 'file:run');

        self::assertSame(1, $tester->execute(['file' => $this->file, '--var' => ['amont=1']]));
        self::assertJsonStringEqualsJsonString(
            '{"ok": false, "problems": [{"path": "vars.amont", "message": "Not declared in vars; only declared variables can be set from outside."}]}',
            $tester->getDisplay(),
        );
    }

    public function testExportsSchemas(): void
    {
        $tester = self::tester(Apps::admin(), 'file:schema');

        self::assertSame(0, $tester->execute([]));
        self::assertStringContainsString('"title": "icphp run file"', $tester->getDisplay());

        self::assertSame(0, $tester->execute(['action' => 'billing.refund-payment']));
        self::assertStringContainsString('"amountCents"', $tester->getDisplay());
        self::assertStringNotContainsString('$defs', $tester->getDisplay());
    }

    private static function tester(Caller $caller, string $command): CommandTester
    {
        $application = new Application();
        Apps::runFiles($caller)->addTo($application);

        return new CommandTester($application->find($command));
    }
}
