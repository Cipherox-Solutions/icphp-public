# icphp/mcp

The MCP surface of `icphp/actions`: every action exposed to `Icphp\Mcp\Mcp::class` becomes an MCP tool named
`<space>_<action>` (`billing_refund_payment`), built on php-mcp/server.

```php
$mcp = new Mcp($registry, new Pipeline($container), $caller, name: 'billing', version: '1.0.0');
$mcp->serveStdio();                    // stdin/stdout until the client disconnects
$server = $mcp->server();              // or listen on any php-mcp transport yourself
```

- The tool's input schema is the action's input DTO (`JsonSchema::forInput`); `readOnlyHint` follows `#[Reads]`.
- Calls skip php-mcp's handler binding: `ActionDispatcher` runs them through the shared pipeline, so permissions,
  validation and errors match every other surface.
- The result is one text item holding the envelope JSON; `isError` is true when `ok` is false.
- All tools run as the one `Caller` given to `Mcp`: a stdio server is one agent's process.
- php-mcp's stdio transport does not run on Windows (non-blocking pipes); use WSL or Docker there.

## Public API

- `Mcp` (implements `Surface`, `id()` = `mcp`): `hasTool`, `call(tool, arguments): Outcome`, `tool(action): Tool`,
  `server(?container, logger): Server`, `serveStdio(?container, logger)`.
- `ActionDispatcher`: the php-mcp `Dispatcher` that answers action tools.
- `EmptyContainer`: the PSR-11 container php-mcp gets when none is given.
