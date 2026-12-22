<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$isVercel = getenv('VERCEL') !== false
    || isset($_ENV['VERCEL'])
    || isset($_SERVER['VERCEL']);

if ($isVercel) {
    $tmpBase = '/tmp';
    $directories = [
        $tmpBase.'/bootstrap/cache',
        $tmpBase.'/storage/app',
        $tmpBase.'/storage/framework/cache/data',
        $tmpBase.'/storage/framework/sessions',
        $tmpBase.'/storage/framework/views',
        $tmpBase.'/storage/logs',
    ];

    foreach ($directories as $directory) {
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
    }

    $cacheOverrides = [
        'APP_CONFIG_CACHE' => $tmpBase.'/bootstrap/cache/config.php',
        'APP_EVENTS_CACHE' => $tmpBase.'/bootstrap/cache/events.php',
        'APP_PACKAGES_CACHE' => $tmpBase.'/bootstrap/cache/packages.php',
        'APP_ROUTES_CACHE' => $tmpBase.'/bootstrap/cache/routes.php',
        'APP_SERVICES_CACHE' => $tmpBase.'/bootstrap/cache/services.php',
        'VIEW_COMPILED_PATH' => $tmpBase.'/storage/framework/views',
    ];

    foreach ($cacheOverrides as $key => $value) {
        if (empty($_ENV[$key]) && empty($_SERVER[$key]) && getenv($key) === false) {
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
}

if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

if ($isVercel) {
    $app->useStoragePath('/tmp/storage');
}

$app->handleRequest(Request::capture());
