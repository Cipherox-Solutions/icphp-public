# icphp/infrastructure

Run-once seeders with contexts, and third-party integrations with typed settings, for Ironclad PHP apps.
The installer wires both into `bin/console` (`seed`, `seed:status`, `integrations:list`).

## Seeds

```php
#[Seed('billing', 'reference-plans')]                      // base: runs everywhere
final readonly class ReferencePlans implements Seeder { public function run(): void { /* ... */ } }

#[Seed('billing', 'sample-payments', context: 'sample')]   // only with --context=sample
final readonly class SamplePayments implements Seeder { public function run(): void { /* ... */ } }

$seeds = new Seeds(
    SeedCatalog::of(new ReferencePlans($plans), new SamplePayments($payments)),
    SpaceOrder::fromSpaces(AppSpaces::load()), // spaces' manifests: dependencies seed first
    new DbalSeedLedger($connection),         // or CycleSeedLedger, MongoSeedLedger, MemorySeedLedger
);
$seeds->run(new StringList('sample'));      // SeedReport: ->ran, ->skipped
```

- The id is `<space>.<name>` (kebab-case, unique). A seeder runs once; the ledger records the id.
- The base context always runs; other contexts run only when named. An unknown context throws.
- Order: the space's position in `SpaceOrder`, then base before other contexts, then id. `fromSpaces()` takes the
  enabled spaces from core's `SpaceRegistry` (each after its `#[DependsOn]`) and skips a disabled space's seeders;
  `of('a', 'b')` is an explicit list. A seeder whose space the order does not know throws.
- DBAL and Cycle ledgers run the seeder and its record in one transaction on the app's connection: a failing
  seeder leaves nothing behind and throws `SeedingFailed` ("Seeder billing.x failed: ..."). MongoDB has no
  transaction: the record is written after the seeder succeeds, so a seeder must be safe to re-run after a crash.
- The ledger table or collection is `icphp_seeds`, created on first use. Hide it from schema diff tools
  (the installer's DBAL connection filters `DbalSeedLedger::TABLE`).

Console: `new SeedCommand($seeds)` (`seed [--context=sample ...] [--dry-run]`), `new SeedStatusCommand($seeds)`.

## Integrations

```php
final readonly class MailSettings { public function __construct(public string $host, public int $port, #[\SensitiveParameter] public string $apiKey) {} }

final readonly class MailIntegration extends Integration
{
    public function __construct(Env $env) { parent::__construct('mail', 'MAIL_', MailSettings::class, $env); }
}

$integrations = new Integrations(new MailIntegration(Env::fromProcess()));
```

- `MAIL_HOST`, `MAIL_PORT`, `MAIL_API_KEY` map onto the DTO's camelCase properties with Valinor (scalars cast,
  unknown keys ignored). Empty variables count as unset.
- `status()`: `Configured`; `Missing` (none set: the integration is off); `Invalid` (some set or malformed; the
  problems name the variable and the error code, never the value).
- `isConfigured()` to branch; `configured()` (protected) returns the settings or throws `IntegrationNotConfigured`,
  a `LogicException` naming the variables to set.
- Console: `new IntegrationsCommand($integrations)` (`integrations:list`) prints each integration, its env prefix,
  state and problems, and fails when any is invalid.

## Tests

```
docker compose -f compose.test.yaml run --rm --build infrastructure-php84   # starts postgres, mysql, mongo
docker compose -f compose.test.yaml run --rm --build installer-e2e          # generated apps seed for real
docker compose -f compose.test.yaml down --rmi local -v
```
