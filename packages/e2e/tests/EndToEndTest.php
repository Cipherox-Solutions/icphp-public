<?php

declare(strict_types=1);

namespace App\Tests;

use Icphp\Core\Attribute\Throws;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * The sample app's one action, billing.refund-payment, over every surface: HTTP (php -S) with a bearer token or the
 * browser's session cookie and CSRF token, the console, MCP over stdio and a Redis job. Each surface must refuse a caller without billing.refund and map RefundError statuses.
 */
final class EndToEndTest extends TestCase
{
    private const string HOST = '127.0.0.1:8099';

    private static ?Process $server = null;

    #[\Override]
    public static function setUpBeforeClass(): void
    {
        $redis = new \Redis();
        $redis->connect(self::environment('REDIS_HOST', 'redis'));
        $redis->flushAll();
        self::$server = new Process([\PHP_BINARY, '-S', self::HOST, 'public/index.php'], dirname(__DIR__), null, null, 10);
        self::$server->start();
        self::$server->waitUntil(static fn (string $type, string $output): bool => str_contains($output, 'started'));
        self::$server->setTimeout(null);
    }

    #[\Override]
    public static function tearDownAfterClass(): void
    {
        self::$server?->stop(0);
    }

    public function testPermissionsList(): void
    {
        $list = self::console('', 'permissions:list', '--format=json');
        self::assertSame(0, $list->exitCode, $list->output);
        self::assertStringContainsString('"billing.refund": [', $list->output);
        self::assertStringContainsString('"public": [', $list->output);
    }

    #[Throws(\JsonException::class)]
    public function testHttp(): void
    {
        $ok = self::post('admin-token', ['paymentId' => 1, 'amountCents' => 500]);
        self::assertSame(200, $ok->status, $ok->body);
        self::assertStringContainsString('"ok":true', $ok->body);
        self::assertStringContainsString('"refundedCents":500', $ok->body);
        self::assertStringContainsString('"type":"toast"', $ok->body);

        self::assertSame(403, self::post('viewer-token', ['paymentId' => 1, 'amountCents' => 500])->status);
        self::assertSame(401, self::post('', ['paymentId' => 1, 'amountCents' => 500])->status);
        $error = self::post('admin-token', ['paymentId' => 1, 'amountCents' => 999999]);
        self::assertSame(409, $error->status);
        self::assertStringContainsString('"code":"exceeds_payment"', $error->body);
        self::assertSame(404, self::post('admin-token', ['paymentId' => 7, 'amountCents' => 1])->status);
        self::assertSame(422, self::post('admin-token', ['paymentId' => 'x'])->status);

        $openApi = self::fetch('/openapi.json', null);
        self::assertSame(200, $openApi->status);
        self::assertStringContainsString('"/rest/billing/refund-payment"', $openApi->body);
        self::assertStringContainsString('"409"', $openApi->body);
    }

    #[Throws(\JsonException::class)]
    public function testBrowserSessionNeedsTheCsrfToken(): void
    {
        $refund = ['paymentId' => 1, 'amountCents' => 500];
        $session = 'Cookie: icphp_session=admin; XSRF-TOKEN=t0ken';

        $ok = self::request($session . "\r\nX-CSRF-Token: t0ken", $refund);
        self::assertSame(200, $ok->status, $ok->body);

        $missing = self::request($session, $refund);
        self::assertSame(403, $missing->status);
        self::assertStringContainsString('CSRF token is missing or wrong', $missing->body);
        self::assertSame(403, self::request($session . "\r\nX-CSRF-Token: other", $refund)->status);

        $viewer = self::request("Cookie: icphp_session=viewer; XSRF-TOKEN=t0ken\r\nX-CSRF-Token: t0ken", $refund);
        self::assertSame(403, $viewer->status);
        self::assertStringContainsString('"details":null', $viewer->body);
        self::assertSame(401, self::request('', $refund)->status);
    }

    public function testTheUiClientIsGenerated(): void
    {
        $check = self::console('', 'client:generate', '--check', '../ui/src/client.ts');
        self::assertSame(0, $check->exitCode, $check->output);
    }

    public function testCli(): void
    {
        $ok = self::console('admin', 'billing:refund-payment', '--payment-id=1', '--amount-cents=500');
        self::assertSame(0, $ok->exitCode, $ok->output);
        self::assertStringContainsString('"ok": true', $ok->output);

        $refused = self::console('viewer', 'billing:refund-payment', '--payment-id=1', '--amount-cents=500');
        self::assertSame(1, $refused->exitCode);
        self::assertStringContainsString('"status": 403', $refused->output);

        $error = self::console('admin', 'billing:refund-payment', '--payment-id=2', '--amount-cents=999999');
        self::assertSame(1, $error->exitCode);
        self::assertStringContainsString('"status": 409', $error->output);
        self::assertStringContainsString('"code": "exceeds_payment"', $error->output);
    }

    #[Throws(\JsonException::class)]
    public function testMcpOverStdio(): void
    {
        $viewer = self::mcp('viewer');
        self::assertStringContainsString('"name":"billing_refund_payment"', $viewer->request('tools/list', new \stdClass()));
        $refused = self::callTool($viewer, ['paymentId' => 1, 'amountCents' => 500]);
        self::assertStringContainsString('"isError":true', $refused);
        self::assertStringContainsString('forbidden', $refused);
        self::assertTrue($viewer->closeAndExited(10), 'The MCP server did not exit when its input closed.');

        $admin = self::mcp('admin');
        $ok = self::callTool($admin, ['paymentId' => 1, 'amountCents' => 500]);
        self::assertStringContainsString('"isError":false', $ok);
        self::assertStringContainsString('refundedCents', $ok);
        $error = self::callTool($admin, ['paymentId' => 2, 'amountCents' => 999999]);
        self::assertStringContainsString('"isError":true', $error);
        self::assertStringContainsString('\"status\":409', $error);
        self::assertTrue($admin->closeAndExited(10), 'The MCP server did not exit when its input closed.');
    }

    public function testJobOnRedis(): void
    {
        $refused = self::console('viewer', 'jobs:dispatch', 'billing.refund-payment', '--input={"paymentId":1,"amountCents":500}');
        self::assertSame(1, $refused->exitCode);
        self::assertStringContainsString('"status": 403', $refused->output);

        $queued = self::console('admin', 'jobs:dispatch', 'billing.refund-payment', '--input={"paymentId":1,"amountCents":500}');
        self::assertSame(0, $queued->exitCode, $queued->output);
        self::assertStringContainsString('"queue": "default"', $queued->output);
        $failing = self::console('admin', 'jobs:dispatch', 'billing.refund-payment', '--input={"paymentId":2,"amountCents":999999}');
        self::assertSame(0, $failing->exitCode, $failing->output);

        $worker = self::console('', 'jobs:work', 'default', '--limit=2', '--time-limit=30');
        self::assertSame(0, $worker->exitCode, $worker->output);
        self::assertMatchesRegularExpression('/Job billing\.refund-payment done: \{"ok":true.*"refundedCents":500/', $worker->output);
        self::assertMatchesRegularExpression('/Job billing\.refund-payment failed: \{"ok":false,"status":409.*exceeds_payment/', $worker->output);
        self::assertSame(1, substr_count($worker->output, 'refund-payment done'));
    }

    public function testRunFile(): void
    {
        $ok = self::console('admin', 'file:run', 'run/refunds.yaml');
        self::assertSame(0, $ok->exitCode, $ok->output);
        self::assertSame(2, substr_count($ok->output, '"status": "ran"'), $ok->output);

        $refused = self::console('viewer', 'file:run', 'run/refunds.yaml');
        self::assertSame(1, $refused->exitCode);
        self::assertSame(2, substr_count($refused->output, '"status": "refused"'), $refused->output);

        $unknown = self::console('admin', 'file:run', 'run/refunds.yaml', '--var', 'payment=3', '--plan');
        self::assertSame(1, $unknown->exitCode);
        self::assertSame(2, substr_count($unknown->output, '"code": "unknown_payment"'), $unknown->output);

        $plan = self::console('admin', 'file:run', 'run/refunds.yaml', '--plan');
        self::assertSame(0, $plan->exitCode, $plan->output);
        self::assertSame(2, substr_count($plan->output, '"state": "pending"'), $plan->output);

        $invalid = self::console('admin', 'file:run', 'run/refunds.yaml', '--var', 'amount=1');
        self::assertSame(1, $invalid->exitCode);
        self::assertStringContainsString('"path": "vars.amount"', $invalid->output);

        $schema = self::console('', 'file:schema');
        self::assertSame(0, $schema->exitCode, $schema->output);
        self::assertStringContainsString('"billing.refund-payment"', $schema->output);
    }

    public function testRunFileOnARemoteApp(): void
    {
        $remote = ['file:run', 'run/refunds.yaml', '--remote=http://' . self::HOST, '--prefix=/rest'];

        $ok = self::remoteConsole('admin-token', ...$remote);
        self::assertSame(0, $ok->exitCode, $ok->output);
        self::assertSame(2, substr_count($ok->output, '"status": "ran"'), $ok->output);

        $refused = self::remoteConsole('viewer-token', ...$remote);
        self::assertSame(1, $refused->exitCode);
        self::assertStringContainsString('"status": 403', $refused->output);
    }

    private static function environment(string $name, string $default): string
    {
        $value = getenv($name);

        return is_string($value) && $value !== '' ? $value : $default;
    }

    private static function console(string $caller, string ...$arguments): ConsoleRun
    {
        return self::consoleWith($caller, '', ...$arguments);
    }

    /** The console with no caller of its own, sending ICPHP_REMOTE_TOKEN to the app it runs against. */
    private static function remoteConsole(string $token, string ...$arguments): ConsoleRun
    {
        return self::consoleWith('', $token, ...$arguments);
    }

    private static function consoleWith(string $caller, string $token, string ...$arguments): ConsoleRun
    {
        $process = new Process([\PHP_BINARY, 'bin/console', '--no-ansi', ...array_values($arguments)], dirname(__DIR__), [
            'APP_CALLER' => $caller,
            'ICPHP_REMOTE_TOKEN' => $token,
            'REDIS_DSN' => 'redis://' . self::environment('REDIS_HOST', 'redis') . ':6379',
        ], null, 60);
        $process->run();

        return new ConsoleRun((int) $process->getExitCode(), $process->getOutput() . $process->getErrorOutput());
    }

    #[Throws(\JsonException::class)]
    private static function post(string $token, mixed $body): HttpReply
    {
        return self::request($token === '' ? '' : 'Authorization: Bearer ' . $token, $body);
    }

    #[Throws(\JsonException::class)]
    private static function request(string $headers, mixed $body): HttpReply
    {
        $headers = 'Content-Type: application/json' . ($headers === '' ? '' : "\r\n" . $headers);
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => $headers,
            'content' => json_encode($body, \JSON_THROW_ON_ERROR),
            'ignore_errors' => true,
        ]]);

        return self::fetch('/rest/billing/refund-payment', $context);
    }

    private static function fetch(string $path, mixed $context): HttpReply
    {
        if ($context !== null && !is_resource($context)) {
            throw new \LogicException('The stream context is not a resource.');
        }
        $body = file_get_contents('http://' . self::HOST . $path, false, $context);
        $statusLine = http_get_last_response_headers()[0] ?? '';
        if ($body === false || preg_match('#^HTTP/\S+ (\d{3})#', $statusLine, $match) !== 1) {
            throw new \RuntimeException(sprintf('No HTTP reply from %s.', $path));
        }

        return new HttpReply((int) $match[1], $body);
    }

    #[Throws(\JsonException::class)]
    private static function mcp(string $caller): McpClient
    {
        $client = new McpClient($caller);
        $client->initialize();

        return $client;
    }

    #[Throws(\JsonException::class)]
    private static function callTool(McpClient $client, mixed $arguments): string
    {
        return $client->request('tools/call', ['name' => 'billing_refund_payment', 'arguments' => $arguments]);
    }
}
