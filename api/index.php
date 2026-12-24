<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$isVercel = getenv('VERCEL') !== false
    || isset($_ENV['VERCEL'])
    || isset($_SERVER['VERCEL']);

$sqlitePath = null;
$runMigrations = false;

if ($isVercel) {
    $tmpBase = '/tmp';
    $directories = [
        $tmpBase.'/bootstrap/cache',
        $tmpBase.'/database',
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

    $readEnv = static function (string $key): string {
        return trim((string) ($_ENV[$key] ?? $_SERVER[$key] ?? getenv($key) ?? ''));
    };

    $writeEnv = static function (string $key, string $value): void {
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
        putenv("{$key}={$value}");
    };

    $connection = strtolower($readEnv('DB_CONNECTION'));

    // Kredensial MySQL/TiDB sudah diisi tetapi driver belum diset -> pakai MySQL.
    if (
        $connection === ''
        && $readEnv('DB_HOST') !== ''
        && $readEnv('DB_USERNAME') !== ''
        && $readEnv('DB_DATABASE') !== ''
    ) {
        $connection = 'mysql';
    }

    if (! in_array($connection, ['mysql', 'mariadb', 'pgsql', 'sqlsrv'], true)) {
        // Filesystem Vercel read-only dan database/database.sqlite tidak ikut ter-deploy.
        // Fallback: SQLite sementara di /tmp + auto-migrate agar aplikasi tidak 500.
        $sqlitePath = $tmpBase.'/database/rois-os.sqlite';
        $writeEnv('DB_CONNECTION', 'sqlite');
        $writeEnv('DB_DATABASE', $sqlitePath);
        $runMigrations = ! is_file($sqlitePath) || filesize($sqlitePath) === 0;
    } else {
        $writeEnv('DB_CONNECTION', $connection);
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

if ($runMigrations && $sqlitePath !== null) {
    try {
        $app->make(Kernel::class)->call('migrate', ['--force' => true]);
    } catch (Throwable $exception) {
        error_log('[rois-os] Migrasi database sementara gagal: '.$exception->getMessage());
    }
}

$app->handleRequest(Request::capture());
