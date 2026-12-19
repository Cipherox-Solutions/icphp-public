<?php

declare(strict_types=1);

namespace Icphp\Installer\Generate;

/**
 * Where a generated project gets Ironclad PHP from. Released projects require the single package
 * `icphp/framework` from the public GitHub repository (no Packagist, no npm); with `--core-path` each
 * package is a path repository into the monorepo instead.
 */
final class Distribution
{
    public const string PACKAGE = 'icphp/framework';
    public const string REPOSITORY = 'https://github.com/Cipherox-Solutions/icphp-public';
    /** The @icphp/client tarball inside icphp/framework, seen from frontend/. */
    public const string CLIENT_TARBALL = 'vendor/icphp/framework/packages/client/icphp-client.tgz';

    private function __construct() {}

    /** A package's folder under vendor/, e.g. `core` → `vendor/icphp/framework/packages/core`. */
    public static function vendorDirectory(string $folder, ?string $corePath): string
    {
        return $corePath === null ? 'vendor/icphp/framework/packages/' . $folder : 'vendor/icphp/' . $folder;
    }

    /** The `@icphp/client` dependency of frontend/package.json. */
    public static function clientSpec(?string $corePath): string
    {
        if ($corePath === null) {
            return 'file:../' . self::CLIENT_TARBALL;
        }
        $client = dirname($corePath) . '/client';

        return 'file:' . (self::isAbsolute($client) ? $client : '../' . $client);
    }

    public static function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/') || preg_match('#^[A-Za-z]:[\\\\/]#', $path) === 1;
    }
}
