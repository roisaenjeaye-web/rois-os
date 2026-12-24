<?php

use App\Http\Controllers\Api\CalendarFeedController;
use App\Http\Controllers\Api\CronController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\KingdomJockeyWebhookController;
use App\Http\Controllers\Api\TaskSyncController;
use App\Http\Controllers\Api\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle'])
    ->name('api.telegram.webhook');

Route::get('/cron/run', [CronController::class, 'run'])
    ->name('api.cron.run');

Route::get('/health', HealthController::class)
    ->name('api.health');

Route::get('/calendar.ics', CalendarFeedController::class)
    ->name('api.calendar.ics');

Route::post('/tasks/sync', [TaskSyncController::class, 'sync'])
    ->name('api.tasks.sync');

Route::post('/kingdom-jockey/webhook', [KingdomJockeyWebhookController::class, 'handle'])
    ->name('api.kingdom-jockey.webhook');
