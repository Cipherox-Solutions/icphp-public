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

`Backoff` is an enum: `Fixed`, `Linear`, `Exponential`. Attributes validate their arguments and throw
`InvalidArgumentException` when constructed with bad values.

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
| Checked exception missing from `#[Throws]` | `icphp.missingThrows` | error |
| No `false`/`null` failure returns | `icphp.failureReturn` | warning |
| A returned `Result` must be used | `icphp.discardedResult` | warning |

Generated files (first lines contain `@generated by icphp`) are skipped by every rule.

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
| `watch [--interval=500]` | On save: Rector safe fixes on the saved file, then `generate`. | runs until stopped |
| `warnings [--configuration=phpstan.neon]` | Advisory PHPStan pass with the warning rules. | 0 (1 only if PHPStan crashes) |
