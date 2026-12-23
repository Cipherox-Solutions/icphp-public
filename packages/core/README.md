# icphp/core

The base of Ironclad PHP: the `Result` base class, the scalar collections, the attributes, the strict
PHPStan rules and the `<X>List` / `<X>Map` / `<X>Result` generator with its watcher.
Every other `icphp/*` package depends on it. Requires PHP 8.4+ (8.5 adds `#[\NoDiscard]` warnings).

## Public API

Everything below is stable API. Anything not listed here is internal.

### Runtime (namespace `Icphp\Core`)

| Symbol | What it is |
|---|---|
| `Result` | Abstract base of every generated `<X>Result`. `isOk(): bool`, `isErr(): bool` (both `final`, `#[\NoDiscard]`). |
| `ResultNotChecked` | `LogicException` thrown when `value()` or `error()` is read before `isOk()`/`isErr()`, or on the wrong side. |
| `Collection\TypedList` | Abstract base of every `<X>List`: `Countable`, `IteratorAggregate<int, T>`, `isEmpty()`. |
| `Collection\TypedMap` | Abstract base of every `<X>Map`: `Countable`, `IteratorAggregate<K, V>`, `isEmpty()`. |
| `IntList`, `StringList`, `FloatList`, `BoolList` | Shipped lists of scalars (generated, see below). |
| `IntMap`, `StringMap` | Shipped `string`-keyed maps of `int` and `string`. |

A generated `<X>Result` (here `RefundResult`, value `Refund`, error `RefundError`):

```php
final class RefundResult extends Result
{
    public static function ok(Refund $value): self;
    public static function err(RefundError $error): self;
    public function value(): Refund;      // throws ResultNotChecked unless isOk() was checked and true
    public function error(): RefundError; // throws ResultNotChecked unless isErr() was checked and true
}
```

A generated `<X>List` is immutable; every change returns a new list (`#[\NoDiscard]`):

```php
final class OrderList extends TypedList
{
    public function __construct(Order ...$items);
    public static function fromIterable(iterable $items): self; // TypeError on a wrong item
    public function get(int $index): Order;                     // OutOfRangeException when missing
    public function first(): ?Order;
    public function last(): ?Order;
    public function has(int $index): bool;
    public function contains(Order $item): bool;                // strict (===) comparison
    public function with(Order $item): self;                    // appended
    public function withAll(self $other): self;
    public function without(int $index): self;                  // reindexed
    public function filter(Closure $keep): self;                // Closure(Order): bool
    public function toArray(): array;                           // list<Order>, for outside code
    public function count(): int;
    public function isEmpty(): bool;
    public function getIterator(): Iterator;                    // int => Order
}
```

A generated `<X>Map` is immutable too. Keys are `string` unless `icphp.php` sets `int`, a backed enum or a
`Stringable` class:

```php
final class MoneyMap extends TypedMap
{
    public function __construct();
    public static function fromIterable(iterable $items): self; // TypeError on a wrong key or value
    public function get(string $key, ?Money $default = null): Money; // OutOfBoundsException when missing and no default
    public function has(string $key): bool;
    public function with(string $key, Money $value): self;
    public function without(string $key): self;
    public function keys(): array;                              // list<string>
    public function values(): array;                            // list<Money>
    public function toArray(): array;                           // array<string, Money>; not for enum/object keys
    public function count(): int;
    public function isEmpty(): bool;
    public function getIterator(): Iterator;                    // string => Money
}
```

### Attributes (namespace `Icphp\Core\Attribute`)

| Attribute | Target | Meaning |
|---|---|---|
| `#[Open]` | class | May stay non-final (and is never made final by `watch`). |
| `#[Mutable]` | class | DTO or value object that may stay non-readonly. |
| `#[Reads]` | class, method | No side effects: a query, `GET`, safe to retry. |
| `#[Throws(A::class, B::class)]` | method, function | Checked exceptions it throws; PHPStan reads it as `@throws`. |
| `#[Queue('reports')]` | class | Queue a job runs on. |
| `#[Retry(times: 3, backoff: Backoff::Exponential, delaySeconds: 1)]` | class | Retry policy; without it a job is never retried. |
| `#[Timeout(minutes: 30)]` | class | Hard limit for a job (`hours`, `minutes`, `seconds`; `totalSeconds()`). |
| `#[Schedule('0 3 * * *')]` | class, repeatable | Cron schedule (5 fields). |
| `#[SpaceManifest('billing')]` | class | The space's manifest, `src/Spaces/<Folder>/<Folder>Space.php`; the name is the folder in kebab-case. |
| `#[DependsOn('accounts')]` | class, repeatable | On a manifest: a space this space's code may use. |

`Backoff` is an enum: `Fixed`, `Linear`, `Exponential`. Attributes validate their arguments and throw
`InvalidArgumentException` when constructed with bad values.

### Spaces (namespace `Icphp\Core\Space`)

Every folder under `src/Spaces` is a space with one manifest class:

```php
namespace App\Spaces\Billing;

#[SpaceManifest('billing')]
#[DependsOn('accounts')]
final class BillingSpace
{
}
```

| Symbol | What it is |
|---|---|
| `SpaceRegistry::discover(string $directory, string $namespace, StringList $disabled = new StringList())` | Reads every manifest under `$directory` (`src/Spaces`). |
| `SpaceRegistry::fromConfig(string $directory, string $namespace, string $configFile)` | Same, with the disabled spaces from a file returning `['disabled' => ['name', ...]]`. |
| `SpaceRegistry::of(SpaceDefinitionList $spaces, StringList $disabled = new StringList())` | Same checks on definitions built by hand. |
| `->ordered(): SpaceDefinitionList`, `->names(): StringList` | Enabled spaces, each after its dependencies, independent ones by name: the order migrations and seeds run in. |
| `->has(string)`, `->isEnabled(string)`, `->get(string): SpaceDefinition` | Lookups; `get()` throws on an unknown name. |
| `SpaceDefinition` | `name`, `manifest` (class), `folder`, `dependsOn` (`StringList`). |
| `SpaceName` | `fromFolder('OrderHistory')` is `order-history`; `toFolder()` the reverse. |
| `InvalidSpaces` | `LogicException`: a folder without a manifest, a name that does not match its folder, a duplicate, an unknown or disabled dependency, a cycle (the message shows its path), or disabling an unknown space. |

### PHPStan

- `extension.neon`: the custom rules and the `#[Throws]` support. Auto-included by
  `phpstan/extension-installer`.
- `warnings.neon`: the advisory rules, run by `icphp-core warnings`. Include it in your `phpstan.neon`
  only to promote them to errors.
- `preset.neon`: level max plus `phpstan-strict-rules`, `ergebnis/phpstan-rules`, `shipmonk/phpstan-rules`
  and checked exceptions, tuned to work together. Include it from your `phpstan.neon`, after
  `extension.neon` when that is included by hand (the preset turns `checkedExceptions` on).
  `LogicException` and `Error` (bugs, including `ResultNotChecked`) are unchecked; every other exception
  must be declared with `#[Throws]`.
- Parameters (under `icphp:`): `dtoNamespaceSegments` (default `[Dto]`), `spacesSegment` (`Spaces`),
  `surfacesSegment` (`Surfaces`), `checkedExceptions` (`false`; `preset.neon` turns it on).

| Rule | Identifier | Level |
|---|---|---|
| No `array`/`iterable` in public signatures and public properties | `icphp.arrayInPublicApi` | error |
| No `@param`/`@return`/`@var`/`@throws` docblocks | `icphp.typeDocblock` | error |
| Classes are `final`, `abstract` or `#[Open]` | `icphp.classNotFinal` | error |
| DTOs are `final readonly` | `icphp.dtoNotFinalReadonly` | error |
| `Spaces` never depends on `Surfaces` | `icphp.spacesDependOnSurfaces` | error |
| `Spaces\<A>` uses `Spaces\<B>` only if A's manifest has `#[DependsOn('b')]` | `icphp.undeclaredSpaceDependency` | error |
| Checked exception missing from `#[Throws]` | `icphp.missingThrows` | error |
| No `false`/`null` failure returns | `icphp.failureReturn` | warning |
| A returned `Result` must be used | `icphp.discardedResult` | warning |
| No `global`, `$GLOBALS`, static properties or static variables (PHPUnit test cases may keep static fixtures) | `icphp.globalVariable`, `icphp.mutableStatic` | error |
| No `__get`/`__set`/`__isset`/`__unset`/`__call`/`__callStatic`, no `#[\AllowDynamicProperties]` | `icphp.magicMethod`, `icphp.dynamicProperties` | error |
| Enums instead of constant value sets: `PREFIX_*` groups of distinct ints or identifier-like strings, and `match`/`switch` over a class's constants | `icphp.constantValueSet` | error |
| No string-keyed literal arrays as data: returned, yielded, stored in properties, property defaults or constants | `icphp.stringKeyedArray` | error |
| `#[Immutable]` classes (and their subclasses) hold only readonly properties of immutable types | `icphp.notImmutable` | error |
| `#[Pure]` functions and methods have no side effects | `icphp.impure` | error |
| No `[$value, $error]` tuple returns | `icphp.tupleReturn` | warning |
| Outside input (`$_GET`, `$_POST`, `json_decode(..., true)`, request bodies) is mapped to a DTO with Valinor | `icphp.unmappedInput` | warning |
| No `null` for a `false` failure (`if ($x === false) return null;`) | `icphp.nullableFailure` | warning |
| Services keep no per-request state in properties | `icphp.serviceState` | warning |

Generated files (first lines contain `@generated by icphp`) are skipped by every rule.

`preset.neon` also turns on PHPStan's `checkDynamicProperties`, so writing an undeclared property is an error.

The newer rules are heuristics, tuned for few false positives. What they do not see:

- `icphp.constantValueSet`: sets without a shared `PREFIX_`, and string sets that are not identifier-like
  (`'X-CSRF-Token'`, `'^3.3'`). `MAX_`, `MIN_`, `DEFAULT_`, `LIMIT_`, `SIZE_`, `TIMEOUT_`, `TTL_` are never a set.
- `icphp.stringKeyedArray`: arrays built in a local variable first, and arrays passed as call arguments
  (configuration for libraries). A method implementing a vendor interface (`jsonSerialize()`) may return one.
- `icphp.unmappedInput`: input stored in a variable first and mapped later is still reported; `$_SERVER`
  and `$_ENV` are configuration, not input.
- `icphp.serviceState`: a service is a class whose constructor takes an interface or a `*Repository`,
  `*Service`, `*Client` (and similar) dependency. Readonly, `#[Mutable]` and Doctrine/Cycle entity classes
  are skipped.
- `icphp.impure`: a call PHPStan cannot prove pure is reported unless the callee carries `#[Pure]`, so a
  `#[Pure]` method that builds a value object needs `#[Pure]` on that constructor too.
- `#[Immutable]` treats generated lists and maps as immutable (their methods return new instances) and an
  untyped `array` as mutable (it may hold objects).

### Generator, check and watch (namespace `Icphp\Core\Generator`, `Icphp\Core\Watch`)

```php
$config = Config::load($projectRoot);          // reads icphp.php when present
$generator = Generator::create($config);
$report = $generator->generate();              // writes and deletes files, returns GenerationReport
$report = $generator->check();                 // writes nothing; $report->isClean()
new Watcher($config, $generator, RectorFixer::create($config), intervalMilliseconds: 500)->run($output);
new WarningsPass($projectRoot, 'phpstan.neon')->run($output); // advisory PHPStan pass, exit code 0
```

- `Config`: `root`, `paths` (`StringList`, default `src`), `types` overrides.
- `GenerationReport`: `written`, `deleted`, `stale` (`StringList` of relative paths), `isClean()`, `summary()`.
- `Watcher`: `run(Output): never` polls forever; `start()` and `tick()` run one step each (for tests and hosts).
- `WarningsPass(string $root, string $configuration = 'phpstan.neon', ?string $phpstanBinary = null)`.
- `GeneratorException`: thrown for a missing or ambiguous source class, with the fix in the message.
- `Fixer` interface (`fix(string ...$files): void`), implemented by `RectorFixer`.
- `Rector\FinalizeClassRector`: the Rector rule `watch` uses (honours `#[Open]` and extended classes).

`icphp.php` (optional, project root):

```php
return [
    'paths' => ['src'],
    'types' => [
        'SignupResult' => User::class,                                   // value class
        'PaymentResult' => ['value' => Receipt::class, 'error' => PaymentError::class],
        'OrderMap' => ['key' => OrderId::class],                         // 'int', a backed enum or Stringable
        'App\Billing\TotalMap' => ['key' => 'int', 'value' => 'int'],    // FQCN key wins over short name
    ],
];
```

### Console (namespace `Icphp\Core\Console`)

`vendor/bin/icphp-core <command>` from the project root; the repo CLI (`./my-app`) calls the same classes:
`new Application($root, $output, $errors)->run(new StringList(...$argv))` returns the exit code.
`Output` is a one-method interface (`line(string)`); `StreamOutput` writes to a stream, `BufferedOutput`
collects lines (`lines()`, `text()`).

`Process\Process::run($directory, StringList $command): ProcessResult` (`exitCode`, `stdout`, `stderr`)
runs a command without a shell; the watcher and the warnings pass use it.

| Command | Does | Exit |
|---|---|---|
| `help` | Usage. No command prints it and exits 1. | 0 |
| `generate` | Write every `<X>List`/`<X>Map`/`<X>Result` the code names; delete orphans. | 1 on a source error |
| `check` | Like `generate` without writing. | 1 when stale, missing or orphaned |
| `check --format=json [--configuration=phpstan.neon] [--phpstan=vendor/bin/phpstan]` | The generated-types check plus PHPStan, as one JSON report `{ok, count, diagnostics[{rule, source, file, line, message, hint}], errors[]}`. Each `rule` is a PHPStan identifier (`icphp.*` for the preset's) or `icphp.staleGenerated`, and `hint` says how to fix it; made for coding agents. | 1 unless clean, on a usage error or when PHPStan cannot run |
| `check [--format=json] [--hook] [--configuration=phpstan.neon] [--phpstan=vendor/bin/phpstan] FILE...` | PHPStan with the project config on just those files (paths inside the project, else an error), skipping the generated-types scan; the result cache keeps one file to a few seconds. `--format=json` keeps the report above. `--hook` prints only the problems, one line each (`file:line rule: message Fix: hint`) on stderr and nothing when clean, for agent hooks. | `--hook`: 2 on any problem, 0 when clean; otherwise as above |
| `watch [--interval=500]` | On save: Rector safe fixes on the saved file, then `generate`. | runs until stopped |
| `warnings [--configuration=phpstan.neon]` | Advisory PHPStan pass with the warning rules. | 0 (1 only if PHPStan crashes) |
