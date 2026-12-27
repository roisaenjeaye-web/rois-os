<?php
use App\Http\Controllers\Api\CalendarFeedController;
use App\Http\Controllers\Api\CronController;
use App\Http\Controllers\Api\GeneralIngestController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\InternalControlSummaryController;
use App\Http\Controllers\Api\KingdomJockeyWebhookController;
use App\Http\Controllers\Api\TaskSyncController;
use App\Http\Controllers\Api\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle'])->name('api.telegram.webhook');
Route::get('/cron/run', [CronController::class, 'run'])->name('api.cron.run');
Route::get('/health', HealthController::class)->name('api.health');
Route::get('/calendar.ics', CalendarFeedController::class)->name('api.calendar.ics');
Route::post('/tasks/sync', [TaskSyncController::class, 'sync'])->name('api.tasks.sync');
Route::post('/kingdom-jockey/webhook', [KingdomJockeyWebhookController::class, 'handle'])->name('api.kingdom-jockey.webhook');

Route::prefix('general/ingest')->name('api.general.ingest.')->group(function (): void {
    Route::post('/metrics', [GeneralIngestController::class, 'metrics'])->name('metrics');
    Route::post('/security', [GeneralIngestController::class, 'security'])->name('security');
    Route::post('/ai', [GeneralIngestController::class, 'ai'])->name('ai');
    Route::post('/cron', [GeneralIngestController::class, 'cron'])->name('cron');
    Route::post('/services', [GeneralIngestController::class, 'services'])->name('services');
    Route::post('/backup', [GeneralIngestController::class, 'backup'])->name('backup');
    Route::post('/external-auth', [GeneralIngestController::class, 'externalAuth'])->name('external-auth');
});

Route::get('/internal/control-summary', InternalControlSummaryController::class)->name('api.internal.control-summary');
