<?php

declare(strict_types=1);

/*
 * Builds the root composer.json, the package `icphp/framework`, from the packages' own manifests.
 * Composer reads only the root manifest of a VCS repository, so this one package replaces every
 * sub-package and carries their union of requirements.
 *
 *   php tools/framework.php write   writes composer.json
 *   php tools/framework.php check   fails when composer.json is out of date
 */

const PACKAGES = ['core', 'actions', 'rest', 'cli', 'mcp', 'jobs', 'client', 'run-file', 'infrastructure', 'installer'];
// PHP extensions only some modules need: a requirement would block every other app, so they are suggested.
const SUGGESTED_EXTENSIONS = ['ext-redis' => 'Redis queues for icphp/jobs.', 'ext-pcntl' => 'Job timeouts in icphp/jobs.'];

$root = dirname(__DIR__);
$mode = $argv[1] ?? '';
if (!in_array($mode, ['write', 'check'], true)) {
    fwrite(STDERR, "Usage: php tools/framework.php write|check\n");
    exit(2);
}

/** @return array<string, mixed> */
function readJson(string $path): array
{
    $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($decoded)) {
        throw new RuntimeException("$path is not a JSON object.");
    }

    return $decoded;
}

$require = [];
$replace = [];
$autoload = [];
$bin = [];
$suggest = [];
foreach (PACKAGES as $folder) {
    $manifest = readJson("$root/packages/$folder/composer.json");
    $name = $manifest['name'];
    $replace[$name] = 'self.version';
    foreach ($manifest['require'] ?? [] as $package => $constraint) {
        if (str_starts_with($package, 'icphp/')) {
            continue;
        }
        if (isset(SUGGESTED_EXTENSIONS[$package])) {
            $suggest[$package] = SUGGESTED_EXTENSIONS[$package];
            continue;
        }
        if (isset($require[$package]) && $require[$package] !== $constraint) {
            throw new RuntimeException("$package is required as \"{$require[$package]}\" and as \"$constraint\" (packages/$folder): use one constraint.");
        }
        $require[$package] = $constraint;
    }
    foreach ($manifest['autoload']['psr-4'] ?? [] as $namespace => $directory) {
        $autoload[$namespace] = "packages/$folder/$directory";
    }
    foreach ($manifest['bin'] ?? [] as $file) {
        $bin[] = "packages/$folder/$file";
    }
}
ksort($require);
ksort($suggest);

$framework = [
    'name' => 'icphp/framework',
    'description' => 'Ironclad PHP: a strict PHP preset and starter kit. Core rules, actions, surfaces, the TypeScript client and the installer in one package.',
    'type' => 'phpstan-extension',
    'license' => 'Apache-2.0',
    'keywords' => ['strict', 'phpstan', 'result', 'actions', 'starter kit'],
    'homepage' => 'https://github.com/Cipherox-Solutions/icphp-public',
    'require' => $require,
    'replace' => $replace,
    'suggest' => $suggest,
    'autoload' => ['psr-4' => $autoload],
    'bin' => $bin,
    'extra' => ['phpstan' => ['includes' => ['packages/core/extension.neon']]],
];
$json = json_encode($framework, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

$target = "$root/composer.json";
if ($mode === 'write') {
    file_put_contents($target, $json);
    echo "composer.json written.\n";
    exit(0);
}
if (!is_file($target) || file_get_contents($target) !== $json) {
    fwrite(STDERR, "composer.json is out of date: run php tools/framework.php write.\n");
    exit(1);
}
echo "composer.json is up to date.\n";
