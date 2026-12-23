# icphp/actions

One typed PHP function, exposed on many surfaces (REST, CLI, MCP, jobs) through one shared pipeline:
permission check (deny by default), validation (Valinor), invoke, map the result or error.
Requires PHP 8.4+ and `icphp/core`.

```php
#[Action('Refund part or all of a payment.')]
#[Space('billing')]
#[Permission('billing.refund')]
#[Expose(All::class)]               // or Expose(Rest::class, Cli::class)
final readonly class RefundPayment
{
    public function __construct(private Payments $payments) {}

    public function __invoke(RefundRequest $request, Effects $effects): RefundResult
    {
        // ...
        $effects->toast('Refunded.');

        return RefundResult::ok(new Refund(...));
    }
}

enum RefundError: string
{
    case InvalidAmount = 'invalid_amount';          // 422 by default
    #[Status(404)] case UnknownPayment = 'unknown_payment';
}
```

## Public API (namespace `Icphp\Actions`)

### Attributes (`Attribute\`)

| Attribute | Target | Rules |
|---|---|---|
| `Action(string $description = '')` | class | Marks an action. The class must be `final`. |
| `Space(string $name)` | class | Required. Lowercase kebab (`billing`, `user-admin`). |
| `Permission(string $name)` | class | `<space>.<name>`, for example `billing.refund`. |
| `PublicAccess` | class | Anyone may call it. (`Public` is a reserved word in PHP.) |
| `Expose(string ...$surfaces)` | class | At least one `Surface` class, or `All::class`. Without it the action is on no surface. |
| `Status(int $code)` | enum case or error class | HTTP-style status 400–599 for an error. Default 422. |

Also read: `Icphp\Core\Attribute\Reads` (REST serves the action on `GET`), and for jobs `Queue`, `Retry`,
`Timeout`, `Schedule` from core.

An action has exactly one of `#[Permission]` or `#[PublicAccess]`. With neither it is refused on every
surface (deny by default) and the PHPStan rule `icphp.actionWithoutAccess` reports it.

`__invoke` takes at most one input DTO and one `Effect\Effects`, both by class type, and declares a return
type: a generated `<X>Result` (error enum or error DTO), a DTO, a List or Map, a scalar or `void`.

An action may also have a public `plan()` that takes the same input DTO, has no `Effects`, and returns the same type:
what the action would do, without doing it. Run files call it for `--plan`.

### Names

`ActionName` (`space`, `slug`), from `#[Space('billing')]` and class `RefundPayment`:

| Method | Value | Used by |
|---|---|---|
| `id()` | `billing.refund-payment` | registry, jobs, error messages |
| `path()` | `/billing/refund-payment` | REST |
| `command()` | `billing:refund-payment` | CLI |
| `tool()` | `billing_refund_payment` | MCP (tool names allow no dots) |
| `camel()` | `billingRefundPayment` | OpenAPI `operationId`, the generated client |

### Registry

- `ActionRegistry::discover(string $directory, string $namespace, ?string $cacheFile = null)`: scans a PSR-4
  folder for `#[Action]` classes. With a cache file, the class list is written once and read after that
  (delete the file, or run `vendor/bin/icphp-actions cache <dir> <namespace> <file>` on deploy).
- `ActionRegistry::fromClasses(StringList)`, `new ActionRegistry(ActionDefinition ...)`.
- `forSpaces(SpaceRegistry)`: keeps the actions of enabled spaces (core's `SpaceRegistry`, read from the
  space manifests); an action whose `#[Space]` has no manifest is an `InvalidAction`. Boot calls it.
- `has(id)`, `get(id)` (`UnknownAction` when missing), `all()`, `exposedTo(Surface::class)`, `permissions()`.
- `ActionDefinition`: `class`, `name`, `description`, `permission`, `isPublic`, `surfaces`, `reads`,
  `inputClass`, `takesEffects`; `isExposedTo(surfaceClass)`, `isCallableBy(Caller)`.
- `ActionReader::read(class)` checks one class; every problem is an `InvalidAction` with the fix.
- `PermissionCatalog`: `spaces()`, `forSpace(space)`, `all()`: every permission the actions name.

### Calling

- `Caller` interface: `id()`, `isAuthenticated()`, `can(permission)`. `GrantedCaller::of(id, ...permissions)`
  supports `*` and `space.*`; `GrantedCaller::anonymous()`.
- `Input`: `none()`, `fromValues(mixed)` (strict types), `fromJson(string)`, `fromText(StringMap)` (CLI options
  and query strings: `"5"` maps to an `int`).
- `Pipeline(ContainerInterface)`: `run(ActionDefinition, Input, Caller): Outcome`; or `prepare()` (permission and
  validation, returns a `Call`) then `invoke(Call)`, which jobs use to refuse bad calls before queuing. `plan(Call)`
  calls the action's `plan()`; `inputErrors(ActionDefinition, Input)` validates input without a permission check.
- `Outcome::fromEnvelope(stdClass)` reads an envelope back (`MalformedEnvelope` when it is not one).
- `AutowireContainer`: a small PSR-11 container (constructor autowiring, `with(id, object)`), for apps without one.
- `Surface` interface: `static id(): string`; each surface package ships one (`Icphp\Rest\Rest`, ...).

### Outcome and envelope

Every surface returns the same envelope (`Outcome::toJson()`, `envelope()`):

```json
{"ok": true, "status": 200, "value": {"paymentId": 1}, "effects": [{"type": "toast", "message": "Refunded.", "level": "info"}]}
{"ok": false, "status": 404, "error": {"code": "unknown_payment", "details": null}, "effects": []}
{"ok": false, "status": 422, "error": {"code": "invalid_input", "details": null}, "errors": {"amountCents": ["..."]}, "effects": []}
```

| Case | Status | Code |
|---|---|---|
| ok | 200 | |
| error enum case or error DTO | `#[Status]`, else 422 | backed value, else snake_case case name (DTO: snake_case class name, `details` = the DTO) |
| invalid input | 422 | `invalid_input`, field messages in `errors` |
| no caller, action needs a permission | 401 | `unauthenticated` |
| permission missing, or no access attribute | 403 | `forbidden` |
| malformed request (bad JSON) | 400 | `malformed_request` |
| no action at that route or tool name | 404 | `not_found` |

`Outcome`: `kind` (`OutcomeKind`), `status`, `isOk()`, `errorCode()`, `envelope()`, `toJson()`.
`ErrorCase::of(error)`, `ErrorCase::allOf(errorClass)` give codes and statuses (OpenAPI uses them).
`Normalizer::normalize()` turns DTOs, enums, Lists, Maps and dates into JSON values.

### Effects (`Effect\`)

`Effects` (pass it to `__invoke`): `redirect(url)`, `toast(message, ToastLevel)`, `reload()`, `emit(event, ?detail)`,
`add(Effect)`. Each is `{"type": ...}` in the envelope; `@icphp/client` applies them in the browser.

### Schemas (`Schema\`)

`JsonSchema::forInput(action)`, `forOutput(action)`, `forClass(class)`: JSON Schema from native types (scalars,
nullables, enums, dates, DTO constructors, generated Lists and Maps). `properties()`, `type()`, `toJson()`.
`TypeSchemas::errorClass(action)` names the error type of a Result return.

### PHPStan

Installed through `phpstan/extension-installer`: rule `icphp.actionWithoutAccess` (an `#[Action]` with neither,
or both, of `#[Permission]` and `#[PublicAccess]`).

## Tests

`composer test`: PHPUnit, PHPStan max with the core preset, and the generated types check. Run in Docker:
`docker compose -f compose.test.yaml run --rm --build actions` from the repo root.
