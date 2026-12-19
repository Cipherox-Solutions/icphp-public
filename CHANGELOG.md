# Changelog

All notable changes to Ironclad PHP. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow [Semantic Versioning](https://semver.org/). Until 1.0, a minor version may break the API.

## [Unreleased]

## [0.1.0] - 2026-12-19

### Added

- `icphp/framework`: one Composer package, installed from GitHub, that carries every package below.
- `icphp/core`: the PHPStan preset and rules, `Result`, typed lists and maps, the type generator, and `icphp-core generate|check|watch|warnings`.
- `icphp/actions`: typed actions with deny-by-default permissions, Valinor input, the `Outcome` envelope and effects.
- Surfaces `icphp/rest`, `icphp/cli`, `icphp/mcp` and `icphp/jobs` (Symfony Messenger on Redis).
- `icphp/client` and `@icphp/client`: the TypeScript client generator and its runtime, with `useAction` for Vue. The npm package ships as a tarball inside `icphp/framework`.
- `icphp new` and `icphp add`: the installer, with light, standard and full kits, Docker, databases and the Astro + Vue front end.

[Unreleased]: https://github.com/Cipherox-Solutions/icphp-public/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/Cipherox-Solutions/icphp-public/releases/tag/v0.1.0
