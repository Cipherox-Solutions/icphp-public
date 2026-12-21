<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests;

use PHPUnit\Framework\TestCase;

final class BinTest extends TestCase
{
    /** A path repository with `symlink: true` puts the bin where neither relative guess finds vendor/autoload.php. */
    public function testTheBinLoadsTheAutoloaderComposersProxyNames(): void
    {
        $directory = sys_get_temp_dir() . '/icphp-actions-bin-' . bin2hex(random_bytes(4));
        mkdir($directory . '/bin', 0777, true);
        $bin = $directory . '/bin/icphp-actions';
        copy(dirname(__DIR__) . '/bin/icphp-actions', $bin);
        $cacheFile = $directory . '/actions.php';
        $proxy = sprintf(
            '$GLOBALS["_composer_autoload_path"] = %s; $_SERVER["argv"] = ["icphp-actions", "cache", %s, %s, %s]; include %s;',
            var_export(dirname(__DIR__) . '/vendor/autoload.php', true),
            var_export(__DIR__ . '/Fixture/Billing', true),
            var_export('Icphp\\Actions\\Tests\\Fixture\\Billing', true),
            var_export($cacheFile, true),
            var_export($bin, true),
        );
        try {
            exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($proxy) . ' 2>&1', $output, $exitCode);

            self::assertSame(0, $exitCode, implode("\n", $output));
            self::assertFileExists($cacheFile);
        } finally {
            array_map('unlink', array_filter([$bin, $cacheFile], 'is_file'));
            rmdir($directory . '/bin');
            rmdir($directory);
        }
    }
}
