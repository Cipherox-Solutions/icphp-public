<?php

declare(strict_types=1);

namespace App\Tests;

use Icphp\Core\Attribute\Throws;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

/** Talks JSON-RPC to bin/mcp over stdio, one line per message. */
final class McpClient
{
    private readonly InputStream $input;
    private readonly Process $process;
    private string $buffer = '';
    private int $nextId = 1;

    public function __construct(string $caller)
    {
        $this->input = new InputStream();
        $this->process = new Process([\PHP_BINARY, 'bin/mcp'], dirname(__DIR__), ['APP_CALLER' => $caller], null, 30);
        $this->process->setInput($this->input);
        $this->process->start();
    }

    #[Throws(\JsonException::class)]
    public function initialize(): string
    {
        $reply = $this->request('initialize', [
            'protocolVersion' => '2025-03-26',
            'capabilities' => new \stdClass(),
            'clientInfo' => ['name' => 'icphp-e2e', 'version' => '1.0.0'],
        ]);
        $this->input->write('{"jsonrpc":"2.0","method":"notifications/initialized"}' . "\n");

        return $reply;
    }

    /** Sends a request and returns the reply line, which must carry the request's id. */
    #[Throws(\JsonException::class)]
    public function request(string $method, mixed $params): string
    {
        $id = $this->nextId++;
        $this->input->write(json_encode(['jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => $params], \JSON_THROW_ON_ERROR) . "\n");
        $line = $this->readLine(15);
        if (!str_contains($line, sprintf('"id":%d', $id))) {
            throw new \RuntimeException(sprintf('Expected the reply to request %d, got: %s', $id, $line));
        }

        return $line;
    }

    /** Closes stdin and reports whether the server exited by itself within $seconds. */
    public function closeAndExited(int $seconds): bool
    {
        $this->input->close();
        $deadline = microtime(true) + $seconds;
        while ($this->process->isRunning() && microtime(true) < $deadline) {
            usleep(100_000);
        }
        $exited = !$this->process->isRunning();
        $this->process->stop(0);

        return $exited;
    }

    private function readLine(int $seconds): string
    {
        $deadline = microtime(true) + $seconds;
        while (!str_contains($this->buffer, "\n")) {
            if (microtime(true) > $deadline || !$this->process->isRunning()) {
                throw new \RuntimeException(sprintf(
                    'No reply line within %d seconds. Output: "%s". Errors: "%s".',
                    $seconds,
                    $this->buffer,
                    $this->process->getErrorOutput(),
                ));
            }
            usleep(20_000);
            $this->buffer .= $this->process->getIncrementalOutput();
        }
        $parts = explode("\n", $this->buffer, 2);
        $this->buffer = $parts[1] ?? '';

        return $parts[0];
    }
}
