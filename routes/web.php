<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Middleware\OwnerAuthMiddleware;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware([OwnerAuthMiddleware::class])->prefix('dashboard')->name('dashboard')->group(function (): void {
    Route::get('/', [DashboardController::class, 'index']);
    Route::get('/calendar-events', [DashboardController::class, 'calendarEvents'])->name('.calendar-events');
    Route::post('/sync-ics', [DashboardController::class, 'syncIcs'])->name('.sync-ics');

    Route::post('/tasks', [DashboardController::class, 'storeTask'])->name('.tasks.store');
    Route::put('/tasks/{task}', [DashboardController::class, 'updateTask'])->name('.tasks.update');
    Route::patch('/tasks/{task}/toggle', [DashboardController::class, 'toggleTask'])->name('.tasks.toggle');
    Route::delete('/tasks/{task}', [DashboardController::class, 'destroyTask'])->name('.tasks.destroy');

    Route::post('/schedules', [DashboardController::class, 'storeSchedule'])->name('.schedules.store');
    Route::put('/schedules/{schedule}', [DashboardController::class, 'updateSchedule'])->name('.schedules.update');
    Route::patch('/schedules/{schedule}/toggle', [DashboardController::class, 'toggleSchedule'])->name('.schedules.toggle');
    Route::delete('/schedules/{schedule}', [DashboardController::class, 'destroySchedule'])->name('.schedules.destroy');

    Route::post('/betta', [DashboardController::class, 'storeBetta'])->name('.betta.store');
    Route::put('/betta/{betta}', [DashboardController::class, 'updateBetta'])->name('.betta.update');
    Route::patch('/betta/{betta}/done', [DashboardController::class, 'markDoneBetta'])->name('.betta.done');
    Route::patch('/betta/{betta}/toggle', [DashboardController::class, 'toggleBetta'])->name('.betta.toggle');
    Route::delete('/betta/{betta}', [DashboardController::class, 'destroyBetta'])->name('.betta.destroy');

    Route::put('/budget-settings', [DashboardController::class, 'updateBudgetSettings'])->name('.budget.update');

    Route::post('/cashflows', [DashboardController::class, 'storeCashflow'])->name('.cashflows.store');
    Route::put('/cashflows/{cashflow}', [DashboardController::class, 'updateCashflow'])->name('.cashflows.update');
    Route::delete('/cashflows/{cashflow}', [DashboardController::class, 'destroyCashflow'])->name('.cashflows.destroy');

    Route::post('/trades', [DashboardController::class, 'storeTrade'])->name('.trades.store');
    Route::put('/trades/{trade}', [DashboardController::class, 'updateTrade'])->name('.trades.update');
    Route::delete('/trades/{trade}', [DashboardController::class, 'destroyTrade'])->name('.trades.destroy');

    Route::post('/notes', [DashboardController::class, 'storeNote'])->name('.notes.store');
    Route::put('/notes/{note}', [DashboardController::class, 'updateNote'])->name('.notes.update');
    Route::delete('/notes/{note}', [DashboardController::class, 'destroyNote'])->name('.notes.destroy');
});
