<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class HealthController extends Controller
{
    /**
     * Ringkasan kondisi runtime untuk diagnosa cepat (tanpa membocorkan secret).
     */
    public function __invoke(): JsonResponse
    {
        $connection = (string) config('database.default');
        $sqlitePath = $connection === 'sqlite'
            ? (string) config('database.connections.sqlite.database')
            : null;

        $ephemeral = $sqlitePath !== null && str_starts_with($sqlitePath, '/tmp/');

        $database = [
            'connection' => $connection,
            'ephemeral' => $ephemeral,
            'persistent' => ! $ephemeral,
        ];

        if ($sqlitePath !== null) {
            $database['sqlite_path'] = $sqlitePath;
            $database['sqlite_exists'] = $sqlitePath === ':memory:' || is_file($sqlitePath);

            if ($ephemeral && is_file($sqlitePath)) {
                $database['ephemeral_since'] = date('c', (int) filemtime($sqlitePath));
            }
        }

        $connected = true;
        $databaseError = null;

        try {
            DB::connection()->getPdo();
        } catch (Throwable $exception) {
            $connected = false;
            $databaseError = $exception->getMessage();
        }

        $migrations = [
            'ran' => null,
            'available' => count(glob(database_path('migrations/*.php')) ?: []),
            'pending' => null,
        ];

        if ($connected) {
            try {
                if (Schema::hasTable('migrations')) {
                    $migrations['ran'] = DB::table('migrations')->count();
                    $migrations['pending'] = max(0, $migrations['available'] - $migrations['ran']);
                }
            } catch (Throwable) {
                // Biarkan null: status migrasi tidak bisa ditentukan.
            }
        }

        $database['connected'] = $connected;
        $database['error'] = $databaseError;

        $checks = [
            'app_key' => trim((string) config('app.key')) !== '',
            'owner_login' => trim((string) config('services.rois.owner_username')) !== ''
                && trim((string) config('services.rois.owner_password')) !== '',
            'cron_secret' => trim((string) config('services.rois.cron_secret')) !== '',
            'telegram_bot' => trim((string) config('services.telegram.bot_token')) !== '',
            'telegram_owner_chat' => trim((string) config('services.telegram.owner_chat_id')) !== '',
            'ai_provider' => trim((string) config('services.deepseek.api_key')) !== ''
                || trim((string) config('services.openrouter.api_key')) !== '',
        ];

        $warnings = [];

        if (! $connected) {
            $warnings[] = 'Koneksi database gagal: '.($databaseError ?? 'tidak diketahui');
        }

        if ($ephemeral) {
            $warnings[] = 'Database sementara di /tmp aktif — data hilang saat instance Vercel dingin. '
                .'Set DB_CONNECTION=mysql, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD lalu jalankan migrate.';
        }

        if ($migrations['pending'] !== null && $migrations['pending'] > 0) {
            $warnings[] = sprintf(
                'Ada %d migrasi belum dijalankan (jalankan: php artisan migrate --force).',
                $migrations['pending']
            );
        }

        if (! $checks['app_key']) {
            $warnings[] = 'APP_KEY belum diset — enkripsi cookie/sesi akan gagal.';
        }

        if (! $checks['owner_login']) {
            $warnings[] = 'OWNER_USERNAME / OWNER_PASSWORD belum diset — login dashboard tidak dapat dipakai.';
        }

        if (! $checks['cron_secret']) {
            $warnings[] = 'CRON_SECRET belum diset — semua request ke /api/cron/run akan ditolak (403).';
        }

        if (! $checks['telegram_bot'] || ! $checks['telegram_owner_chat']) {
            $warnings[] = 'TELEGRAM_BOT_TOKEN / TELEGRAM_OWNER_CHAT_ID belum lengkap — notifikasi & webhook nonaktif.';
        }

        if (! $checks['ai_provider']) {
            $warnings[] = 'DEEPSEEK_API_KEY / OPENROUTER_API_KEY belum diset — fitur AI Coach nonaktif.';
        }

        return response()->json([
            'ok' => $connected,
            'service' => (string) config('app.name'),
            'app' => [
                'env' => (string) config('app.env'),
                'debug' => (bool) config('app.debug'),
                'timezone' => (string) config('app.timezone'),
                'url' => (string) config('app.url'),
                'laravel' => app()->version(),
                'php' => PHP_VERSION,
                'vercel' => getenv('VERCEL') !== false || isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']),
            ],
            'database' => $database,
            'migrations' => $migrations,
            'checks' => $checks,
            'warnings' => $warnings,
        ], $connected ? 200 : 503);
    }
}
