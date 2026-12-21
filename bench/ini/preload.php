<?php

declare(strict_types=1);

// Compiles every class in the authoritative classmap into shared memory at server start.
$classmap = require '/app/vendor/composer/autoload_classmap.php';
foreach ($classmap as $file) {
    try {
        opcache_compile_file($file);
    } catch (Throwable) {
        // A file whose parent class or interface is missing cannot be preloaded; the autoloader loads it on use.
    }
}
