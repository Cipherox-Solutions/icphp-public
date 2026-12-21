<?php

declare(strict_types=1);

// Points a generated app's composer.json files at this checkout instead of GitHub, copied (not symlinked) so the
// vendor directory can move into the app image. Usage: php use-checkout.php <checkout> <composer.json>...
[, $checkout] = $argv;
foreach (array_slice($argv, 2) as $file) {
    $manifest = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    $manifest['repositories'] = [[
        'type' => 'path',
        'url' => $checkout,
        'options' => ['symlink' => false, 'versions' => ['icphp/framework' => '0.1.0']],
    ]];
    file_put_contents($file, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
}
