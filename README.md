# Ironclad PHP

A strict PHP preset: one install that enforces strict types, typed lists and maps, DTOs instead of associative arrays and
explicit error handling, built on PHPStan at level max. Short name and CLI: `icphp`.

- **Rules that hold.** PHPStan max plus strict extensions and custom rules: no arrays in public APIs, final readonly DTOs,
  checked exceptions declared with `#[Throws]`, `Result` for expected failures.
- **Generated types.** Name a class `InvoiceList` or `RefundResult` and the generator writes it; `check` fails on stale files.
- **Actions on every surface.** One typed function with deny-by-default permissions, exposed over REST, the console, MCP
  and Redis jobs.
- **A typed front end.** An Astro + Vue template calls the actions through a generated TypeScript client.
- **A starter CLI.** `icphp new` writes a project that already passes every rule, with Docker, a database and jobs if you
  want them.

Requires PHP 8.4+ and Composer 2.2+. Generated apps run in Docker (FrankenPHP).

## Install

Ironclad PHP is not on Packagist or npm. Composer installs it straight from this repository:

```bash
composer global config repositories.icphp vcs https://github.com/Cipherox-Solutions/icphp-public
composer global require icphp/framework:^0.3
icphp new my-app --kit=full --ui
```

Make sure Composer's global `vendor/bin` is on your `PATH` (`composer global config bin-dir --absolute`).

To add Ironclad PHP to an existing project instead:

```bash
composer config repositories.icphp vcs https://github.com/Cipherox-Solutions/icphp-public
composer require icphp/framework:^0.3
```

## Packages

`icphp/framework` carries all of them; each folder has its own README.

| Package | What it does |
|---|---|
| [`icphp/core`](packages/core/README.md) | PHPStan preset and rules, `Result`, typed collections, the type generator |
| [`icphp/actions`](packages/actions/README.md) | Typed actions, permissions, validation, the outcome envelope and effects |
| [`icphp/rest`](packages/rest/README.md) | Actions as JSON routes with an OpenAPI document |
| [`icphp/cli`](packages/cli/README.md) | Actions as console commands |
| [`icphp/mcp`](packages/mcp/README.md) | Actions as MCP tools |
| [`icphp/jobs`](packages/jobs/README.md) | Actions as Symfony Messenger jobs on Redis, with schedules |
| [`icphp/client`](packages/client/README.md) | The TypeScript client generator and the `@icphp/client` runtime, a PHP REST client |
| [`icphp/run-file`](packages/run-file/README.md) | Actions from YAML or JSON run files, locally or against a remote app |
| [`icphp/installer`](packages/installer/README.md) | `icphp new` and `icphp add` |

## Versions

Releases are git tags (`v0.3.0`); changes are in [CHANGELOG.md](CHANGELOG.md). Until 1.0, a minor version may break the API.

## Contributing

Tests run in Docker on a copy of the source:

```bash
docker compose -f compose.test.yaml run --rm --build core-php85
docker compose -f compose.test.yaml down --rmi local -v
```

## License

Apache-2.0

---

[Project site](https://icphp.cipherox.com) · [Our open-source projects](https://cipherox.com/open-source/) · [Support our open-source work](https://cipherox.com/support/) · Made by [Cipherox](https://cipherox.com/)
