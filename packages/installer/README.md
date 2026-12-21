# icphp/installer

The starter CLI of Ironclad PHP. Creates a project that already passes every rule, and adds modules later.

Ironclad PHP is not on Packagist; Composer installs it from GitHub. The installer ships in `icphp/framework`:

```
composer global config repositories.icphp vcs https://github.com/Cipherox-Solutions/icphp-public
composer global require icphp/framework:^0.2
```

Generated apps require `icphp/framework` from the same repository, and the front end installs `@icphp/client` from the
tarball inside it (`vendor/icphp/framework/packages/client/icphp-client.tgz`), so no npm registry is involved.

```
icphp new my-app                       # asks for a kit
icphp new my-app --kit=full            # no questions
icphp new my-app --kit=standard --no-docker
icphp new my-app --formatter --tests=phpunit --runtime=fpm --docker   # custom, by flags
icphp add docker                       # inside a project; pulls in what it needs
icphp add tests phpunit
```

Local development inside the monorepo: `--core-path=../core` writes path repositories for `icphp/core` and its siblings instead.
`--install` runs `composer install` (root and `.cli`) and the first `generate`.

## Kits

| Kit | Modules |
|---|---|
| light | none: rules, repo CLI, Billing example |
| standard | formatter (Pint), Pest, validation (Valinor), runtime (classic FrankenPHP), Docker, app CLI |
| full | standard + worker mode, AMPHP, Doctrine, Redis jobs, actions on HTTP, CLI, MCP and jobs |
| custom | pick each module, by question or by flag |

Modules: formatter, tests (pest/phpunit), validation, runtime (fpm/worker), async, database (relational/document/both),
jobs (redis/database), docker, app-cli, actions, mcp. Jobs and database need `app-cli`; jobs and mcp need `actions`;
docker needs a runtime; `icphp add` adds those dependencies itself.

Actions (`icphp/actions`) are exposed on the surfaces you have: REST with a runtime, CLI with app-cli, MCP with `--mcp`
(`bin/mcp`), jobs with `--jobs` (`jobs:work <queues>`, `jobs:work schedule`, `jobs:dispatch`). HTTP callers authenticate with
the bearer token in `APP_API_TOKEN`; the console and MCP run as an operator.

## What gets written

Files are Managed (replaced only while untouched; edited ones get a `.icphp-new` next to them), Seed (written once,
yours afterwards) or Merged (`composer.json`: missing packages are added). `.icphp.json` records the choices and hashes.

## Spaces

Each space has a manifest, `src/Spaces/<Space>/<Space>Space.php` with `#[SpaceManifest('<space>')]` and one
`#[DependsOn('<other>')]` per space it uses; `make:action` writes it for a new space. `config/spaces.php` disables
spaces (`['disabled' => ['reports']]`): their actions are not registered and their migrations do not run.
`App::$spaces` (`AppSpaces::load()`) fails at boot on a missing manifest, an unknown or disabled dependency, or a cycle,
and `->ordered()` lists the enabled spaces with each after the ones it depends on (use it to order seeds).

Doctrine migrations live per space in `migrations/<Space>/` (namespace `<App>\Migrations\<Space>`) and run in that
dependency order (`SpaceMigrations`); a folder there that is not a space fails the console. Cycle syncs its tables at
boot and MongoDB has no migrations, so neither has the folder.

## Tests

```
bash bin/test.sh   # builds docker/Dockerfile, runs PHPStan max and PHPUnit in it, removes the image
```

Tests generate every kit into a temp directory and check the tree, `composer.json`, `php -l`, `composer validate`
and `docker compose config` on the output.

## Database

`--database=relational|document|both|none` (or `icphp add database <choice>`).

- `relational` also takes `--orm=doctrine|cycle|dbal` (default doctrine, the full kit's choice) and `--engine=postgres|mysql|mariadb|sqlite` (default postgres).
- `document` is Doctrine MongoDB ODM (`doctrine/mongodb-odm`, `ext-mongodb`).
- `both` installs one of each.
- Docker adds the chosen engine's service (none for sqlite) and `mongo` for documents; the app image gets `pdo_mysql` or `mongodb` as needed.

| Choice | Installs | Generated |
|---|---|---|
| doctrine | doctrine/orm, doctrine/migrations, phpstan/phpstan-doctrine | EntityManager factory with native lazy objects (entities stay `final`), PHPStan mapping check |
| cycle | cycle/orm, cycle/migrations, cycle/annotated | attribute-mapped entity and ORM factory |
| dbal | doctrine/dbal, doctrine/migrations, cuyz/valinor | SQL repository; Valinor maps each row to a DTO at the edge |
| document | doctrine/mongodb-odm, ext-mongodb, phpstan/phpstan-doctrine | DocumentManager factory, `PaymentDocument`, `MongoPayments`, mapping test (no server needed) |
| none | nothing | bring your own; the rules still apply |

Every choice generates a `Payments` repository over a `PaymentRecord`/`PaymentRow` that stays inside `Infrastructure`
and the space's `Persistence` folder. ORM collections stay private; public methods return generated `<X>List`/`<X>Map`,
and lookups that can fail return `<X>Result` (enforced by icphp/core, not by the installer).
`--database=eloquent` (or `--orm=eloquent`) is rejected: magic properties, `__call` and array attributes break the strict rules.

## Seeds and integrations

With `app-cli`, the project requires `icphp/infrastructure` and `bin/console` gets:

- `integrations:list`: each third-party integration, its env prefix and whether its settings are complete.
  The example `src/Infrastructure/Mail/MailIntegration.php` maps `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM` and `MAIL_API_KEY`
  into `MailSettings`; using it while they are unset throws `IntegrationNotConfigured`.
- With a database, `seed` and `seed:status`: `src/Spaces/Billing/Seeds/` has a base seeder (always runs) and a
  `sample` one (`seed --context=sample`). Each runs once; the ledger (`icphp_seeds`) lives in the app's own database
  and commits with the seeder. `src/Infrastructure/AppSeeds.php` lists the seeders and the order of spaces.
