<?php

declare(strict_types=1);

use App\Http\Gateway;
use App\Kernel;
use Symfony\Component\HttpFoundation\Request;

// Under php -S, the built front end in this folder is served as is.
if (PHP_SAPI === 'cli-server') {
    $path = __DIR__ . rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    if (is_file($path) && $path !== __FILE__) {
        return false;
    }
    // A folder's page is sent here: php -S would pick index.php over index.html.
    $page = rtrim($path, '/') . '/index.html';
    if (is_file($page)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($page);

        return true;
    }
}

require dirname(__DIR__) . '/vendor/autoload.php';

new Gateway(Kernel::fromEnvironment())->handle(Request::createFromGlobals())->send();
