# icphp/rest

The REST surface of `icphp/actions`: every action exposed to `Icphp\Rest\Rest::class` is a JSON route, and the
same types give an OpenAPI 3.1 document.

| Action | Route |
|---|---|
| `#[Space('billing')] RefundPayment` | `POST /billing/refund-payment`, JSON body = the input DTO |
| with `#[Reads]` | `GET /billing/list-payments?field=value` (query values cast to the field types) |

```php
// public/index.php
$rest = new Rest($registry, new Pipeline($container), prefix: '/api');
$request = Request::createFromGlobals();
$rest->handle($request, $auth->callerFor($request))->send();
```

## Public API (namespace `Icphp\Rest`)

- `Rest implements Surface`: `new Rest(ActionRegistry, Pipeline, string $prefix = '')`; `id()` is `rest`.
  - `handle(Request, Caller): Response`: always the JSON envelope of `icphp/actions` with its status
    (`application/json`). Unknown route or wrong method: 404 `not_found`; broken JSON: 400 `malformed_request`;
    a repeated query parameter (`a[]=1`): 400.
  - `routes(): RouteCollection` (symfony/routing, named by action id) for apps that route themselves.
  - `path(action)`, `method(action)`.
  - `openApi(title, version): OpenApiDocument`.
- `OpenApiDocument`: `toJson()` (pretty), `jsonSerialize()`. One operation per action: `operationId` is the
  camel name, `tags` the space, `x-icphp-action` the id, `x-icphp-access` the permission or `public`; the
  request body (or query parameters) from the input DTO; 200 with the value schema; one response per error
  status with its codes (from `#[Status]`), plus 401/403 for guarded actions, 422 and 400.
- `ErrorCodes`: error codes grouped by status (used by the document).

Authentication is the app's: it turns the request into a `Caller` (`GrantedCaller::anonymous()` when signed out).
Requires symfony/http-foundation and symfony/routing 7.4 or 8.
