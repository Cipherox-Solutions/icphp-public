<?php

declare(strict_types=1);

namespace App;

use Icphp\Actions\ActionCacheError;
use Icphp\Actions\ActionRegistry;
use Icphp\Actions\AutowireContainer;
use Icphp\Actions\Caller;
use Icphp\Actions\GrantedCaller;
use Icphp\Actions\Pipeline;
use Icphp\Cli\Cli;
use Icphp\Client\GenerateCommand;
use Icphp\Client\TypeScriptClient;
use Icphp\Jobs\Jobs;
use Icphp\Jobs\RedisQueues;
use Icphp\Mcp\Mcp;
use Icphp\Rest\Rest;
use Icphp\RunFile\RunFiles;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\CommandLoader\FactoryCommandLoader;

/** Wires the sample app: actions discovered from src/, one pipeline, four surfaces. */
final readonly class Kernel
{
    public ActionRegistry $registry;
    public Pipeline $pipeline;

    public function __construct(#[\SensitiveParameter] private string $redisDsn)
    {
        try {
            $this->registry = ActionRegistry::discover(__DIR__, __NAMESPACE__, dirname(__DIR__) . '/var/cache/actions.php');
        } catch (ActionCacheError $error) {
            throw new \LogicException($error->getMessage(), 0, $error);
        }
        $this->pipeline = new Pipeline(new AutowireContainer());
    }

    public static function fromEnvironment(): self
    {
        $dsn = getenv('REDIS_DSN');

        return new self(is_string($dsn) && $dsn !== '' ? $dsn : 'redis://redis:6379');
    }

    /** The sample's users: "admin" may refund, "viewer" may not, "" is nobody. */
    public static function caller(string $name): Caller
    {
        return match ($name) {
            '' => GrantedCaller::anonymous(),
            'admin' => GrantedCaller::of('admin', 'billing.refund'),
            'viewer' => GrantedCaller::of('viewer'),
            default => throw new \InvalidArgumentException(sprintf('Unknown caller "%s"; use admin, viewer or nothing.', $name)),
        };
    }

    public function console(Caller $caller, LoggerInterface $logger): Application
    {
        $application = new Application('icphp-e2e', '1.0.0');
        new Cli($this->registry, $this->pipeline, $caller)->addTo($application);
        // Redis is reached only when a jobs command runs.
        $application->setCommandLoader(new FactoryCommandLoader([
            'jobs:work' => fn (): Command => $this->jobs($logger)->workCommand(),
            'jobs:dispatch' => fn (): Command => $this->jobs($logger)->dispatchCommand($caller),
        ]));
        $application->addCommand(new GenerateCommand(new TypeScriptClient($this->registry, $this->rest())));
        new RunFiles($this->registry, $this->pipeline, $caller)->addTo($application);

        return $application;
    }

    public function rest(): Rest
    {
        return new Rest($this->registry, $this->pipeline, '/rest');
    }

    public function mcp(Caller $caller): Mcp
    {
        return new Mcp($this->registry, $this->pipeline, $caller, 'icphp-e2e', '1.0.0');
    }

    public function jobs(LoggerInterface $logger): Jobs
    {
        return new Jobs($this->registry, $this->pipeline, new RedisQueues($this->redisDsn), $logger);
    }
}
