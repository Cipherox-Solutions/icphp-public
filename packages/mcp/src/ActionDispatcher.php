<?php

declare(strict_types=1);

namespace Icphp\Mcp;

use PhpMcp\Schema\Content\TextContent;
use PhpMcp\Schema\Request\CallToolRequest;
use PhpMcp\Schema\Result\CallToolResult;
use PhpMcp\Server\Configuration;
use PhpMcp\Server\Dispatcher;
use PhpMcp\Server\Registry;
use PhpMcp\Server\Session\SubscriptionManager;

/**
 * Sends action tools through the icphp pipeline instead of php-mcp's handler binding, so validation,
 * permissions and the envelope match every other surface.
 */
final class ActionDispatcher extends Dispatcher
{
    public function __construct(Configuration $configuration, Registry $registry, SubscriptionManager $subscriptions, private readonly Mcp $mcp)
    {
        parent::__construct($configuration, $registry, $subscriptions);
    }

    #[\Override]
    public function handleToolCall(CallToolRequest $request): CallToolResult
    {
        if ($this->mcp->hasDevTool($request->name)) {
            $result = $this->mcp->callDevTool($request->name);

            return new CallToolResult([TextContent::make($result->text)], $result->isError);
        }
        if (!$this->mcp->hasTool($request->name)) {
            return parent::handleToolCall($request);
        }
        $outcome = $this->mcp->call($request->name, $request->arguments);

        return new CallToolResult([TextContent::make($outcome->toJson())], !$outcome->isOk());
    }
}
