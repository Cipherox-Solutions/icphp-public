<?php

declare(strict_types=1);

namespace Icphp\Mcp;

use Icphp\Actions\ActionDefinition;
use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Caller;
use Icphp\Actions\Input;
use Icphp\Actions\Outcome;
use Icphp\Actions\Pipeline;
use Icphp\Actions\Schema\JsonSchema;
use Icphp\Actions\Surface;
use Icphp\Core\StringMap;
use PhpMcp\Schema\Implementation;
use PhpMcp\Schema\ServerCapabilities;
use PhpMcp\Schema\Tool;
use PhpMcp\Schema\ToolAnnotations;
use PhpMcp\Server\Configuration;
use PhpMcp\Server\Protocol;
use PhpMcp\Server\Registry;
use PhpMcp\Server\Server;
use PhpMcp\Server\Session\ArraySessionHandler;
use PhpMcp\Server\Session\SessionManager;
use PhpMcp\Server\Session\SubscriptionManager;
use PhpMcp\Server\Transports\StdioServerTransport;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use React\EventLoop\Loop;

/**
 * The MCP surface: each action exposed to Mcp::class is the tool "<space>_<action>", its input schema the DTO's.
 * Every call returns the envelope as JSON text; isError is set when it is not ok. Tools run as one Caller.
 * With DevTools, four more read-only tools (actions_list, permissions_list, spaces_list, check) show an agent the app.
 */
final readonly class Mcp implements Surface
{
    private StringMap $tools;

    public function __construct(
        private ActionRegistry $registry,
        private Pipeline $pipeline,
        private Caller $caller,
        private string $name = 'icphp',
        private string $version = '1.0.0',
        private ?DevTools $dev = null,
        private ?AfterToolCall $afterCall = null,
    ) {
        $tools = new StringMap();
        foreach ($registry->exposedTo(self::class) as $action) {
            if ($dev?->has($action->name->tool()) === true) {
                throw new \LogicException(sprintf('The action %s is the MCP tool "%s", which the dev tools use.', $action->name->id(), $action->name->tool()));
            }
            $tools = $tools->with($action->name->tool(), $action->name->id());
        }
        $this->tools = $tools;
    }

    #[\Override]
    public static function id(): string
    {
        return 'mcp';
    }

    public function hasTool(string $tool): bool
    {
        return $this->tools->has($tool);
    }

    public function hasDevTool(string $tool): bool
    {
        return $this->dev?->has($tool) === true;
    }

    public function callDevTool(string $tool): DevToolResult
    {
        return $this->dev?->call($tool) ?? throw new \LogicException('This MCP server has no dev tools.');
    }

    /** Runs a tool call through the pipeline; an unknown tool is a 404 envelope. */
    public function call(string $tool, mixed $arguments): Outcome
    {
        if (!$this->tools->has($tool)) {
            return Outcome::notFound(sprintf('No tool "%s".', $tool));
        }

        try {
            return $this->pipeline->run($this->registry->get($this->tools->get($tool)), Input::fromValues($arguments), $this->caller);
        } finally {
            $this->afterCall?->afterToolCall();
        }
    }

    public function tool(ActionDefinition $action): Tool
    {
        $properties = [];
        $required = [];
        foreach (JsonSchema::forInput($action)->properties() as $property) {
            $properties[$property->name] = $property->schema->jsonSerialize();
            if ($property->required) {
                $required[] = $property->name;
            }
        }
        $description = $action->description === '' ? $action->name->id() : $action->description;
        $input = ['type' => 'object', 'properties' => $properties, 'required' => $required === [] ? null : $required];

        return Tool::make($action->name->tool(), $input, $description, ToolAnnotations::make(readOnlyHint: $action->reads));
    }

    /** A php-mcp server with one tool per exposed action. Listen on it with any php-mcp transport. */
    public function server(?ContainerInterface $container = null, LoggerInterface $logger = new NullLogger()): Server
    {
        $loop = Loop::get();
        $configuration = new Configuration(
            serverInfo: Implementation::make($this->name, $this->version),
            capabilities: new ServerCapabilities(tools: true, resources: false, prompts: false),
            logger: $logger,
            loop: $loop,
            cache: null,
            container: $container ?? new EmptyContainer(),
        );
        $sessions = new SessionManager(new ArraySessionHandler(), $logger, $loop);
        $registry = new Registry($logger);
        foreach ($this->registry->exposedTo(self::class) as $action) {
            $registry->registerTool($this->tool($action), self::unreachable(...), true);
        }
        $this->dev?->register($registry);
        $subscriptions = new SubscriptionManager($logger);
        $dispatcher = new ActionDispatcher($configuration, $registry, $subscriptions, $this);
        $protocol = new Protocol($configuration, $registry, $sessions, $dispatcher, $subscriptions);

        return new Server($configuration, $registry, $protocol, $sessions);
    }

    /** Serves over stdin/stdout until the client closes them (Linux and macOS; php-mcp has no Windows stdio). */
    public function serveStdio(?ContainerInterface $container = null, LoggerInterface $logger = new NullLogger()): void
    {
        $this->server($container, $logger)->listen(new StdioServerTransport());
    }

    private static function unreachable(): never
    {
        throw new \LogicException('ActionDispatcher answers every action tool; this handler never runs.');
    }
}
