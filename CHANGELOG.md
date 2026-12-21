# Changelog

All notable changes to Ironclad PHP. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow [Semantic Versioning](https://semver.org/). Until 1.0, a minor version may break the API.

## [Unreleased]

## [0.2.0] - 2026-12-21

### Added

- Strict rules in `icphp/core`, as errors: no global variables or mutable statics, no magic methods or dynamic properties, enums instead of constant sets, no string-keyed data arrays, and `#[Immutable]` and `#[Pure]` checked where you use them.
- Warnings from `icphp-core warnings`: tuple returns, unmapped input, nullable failures and state held in services.
- Space manifests: each space declares itself in `<X>Space.php` and lists what it uses with `#[DependsOn]`. Apps get `config/spaces.php` to enable spaces, and migrations run per space in dependency order. The `icphp.undeclaredSpaceDependency` rule fails a space that uses another without declaring it.
- `icphp/infrastructure`: seeds that run once and can be limited to a context (`seed`, `seed:status`), and integrations with typed settings. The installer wires both into apps that have a CLI and a database.
- `permissions:list [--format=json]` lists every permission with its actions and the public actions.
- Contracts are served as OpenAPI at `/openapi.json`, and `client:generate` builds the typed client from them.
- Astro pages can read public `#[Reads]` actions at build time, so the data is in the static HTML.
- Real-stack scenario tests that generate apps and run them against live databases, Redis, a browser and MCP.
- Made for coding agents: generated apps include `AGENTS.md` and `CLAUDE.md`, `icphp-core check --format=json` prints every problem with its rule, file and line, the MCP server can offer read-only dev tools, the repository ships `llms.txt` and `llms-full.txt`, and an agent eval checks that an agent can build on the kit.
- `.docs/benchmarks.md` with the benchmark method and results.

### Changed

- **BREAKING:** every space needs a manifest (`<X>Space.php`). Add one per space, listing its `#[DependsOn]` spaces, before you run `generate` or `check`.
- `icphp-core watch` also adds native return types. It leaves overridable methods alone and never writes docblocks.
- `#[Immutable]` trusts only generated collections.
- Faster HTTP: routes are compiled once, and the container starts two workers per usable CPU (cgroup limits respected). On the benchmark app this raised throughput by 89% to 294% depending on the route.
- Generated apps pass `check` for every database choice, including Cycle on SQLite, and without ternaries in generated code.

### Fixed

- Stale rows: the ORM is cleared after every HTTP request, queue job and MCP tool call, so a long-lived worker no longer returns data from an earlier request.
- `icphp-core warnings` accepts the project's own PHPStan binary, and `actions` finds the autoloader through Composer's bin proxy.
- Cycle apps read `sqlite:///` URLs, and the seed ledger table is found even when an app filters schema assets.

## [0.1.1] - 2026-12-19

### Fixed

- Generated apps set `config.platform.php` to the PHP of their Docker image, so `composer install` resolves the same
  packages on a newer PHP (such as the PHP 8.6 `composer:2` image) instead of failing on dev tools' PHP constraints.
  `icphp add` restores a missing platform and keeps one you set.

### Changed

- The README links the project site, https://icphp.cipherox.com.

## [0.1.0] - 2026-12-19

### Added

- `icphp/framework`: one Composer package, installed from GitHub, that carries every package below.
- `icphp/core`: the PHPStan preset and rules, `Result`, typed lists and maps, the type generator, and `icphp-core generate|check|watch|warnings`.
- `icphp/actions`: typed actions with deny-by-default permissions, Valinor input, the `Outcome` envelope and effects.
- Surfaces `icphp/rest`, `icphp/cli`, `icphp/mcp` and `icphp/jobs` (Symfony Messenger on Redis).
- `icphp/client` and `@icphp/client`: the TypeScript client generator and its runtime, with `useAction` for Vue. The npm package ships as a tarball inside `icphp/framework`.
- `icphp new` and `icphp add`: the installer, with light, standard and full kits, Docker, databases and the Astro + Vue front end.

[Unreleased]: https://github.com/Cipherox-Solutions/icphp-public/compare/v0.2.0...HEAD
[0.2.0]: https://github.com/Cipherox-Solutions/icphp-public/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/Cipherox-Solutions/icphp-public/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/Cipherox-Solutions/icphp-public/releases/tag/v0.1.0
