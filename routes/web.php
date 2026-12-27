<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommandActionController;
use App\Http\Controllers\CommandPageController;
use App\Http\Controllers\OwnerSecurityController;
use App\Http\Controllers\SsoLaunchController;
use App\Http\Middleware\EnsureOwnerTwoFactor;
use App\Http\Middleware\EnsureSudoMode;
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
    Route::get('/calendar-share', [DashboardController::class, 'calendarShare'])->name('.calendar-share');
    Route::post('/reminders/tick', [DashboardController::class, 'tickReminders'])->name('.reminders.tick');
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

    Route::post('/attendance', [DashboardController::class, 'storeAttendance'])->name('.attendance.store');
    Route::delete('/attendance/{attendance}', [DashboardController::class, 'destroyAttendance'])->name('.attendance.destroy');

    Route::post('/lifestyle', [DashboardController::class, 'storeLifestyle'])->name('.lifestyle.store');
    Route::delete('/lifestyle/{lifestyle}', [DashboardController::class, 'destroyLifestyle'])->name('.lifestyle.destroy');

    Route::post('/kingdom', [DashboardController::class, 'storeKingdom'])->name('.kingdom.store');
    Route::patch('/kingdom/{kingdom}/toggle', [DashboardController::class, 'toggleKingdom'])->name('.kingdom.toggle');
    Route::delete('/kingdom/{kingdom}', [DashboardController::class, 'destroyKingdom'])->name('.kingdom.destroy');

    Route::post('/goals', [DashboardController::class, 'storeGoal'])->name('.goals.store');
    Route::put('/goals/{goal}', [DashboardController::class, 'updateGoal'])->name('.goals.update');
    Route::patch('/goals/{goal}/progress', [DashboardController::class, 'addGoalProgress'])->name('.goals.progress');
    Route::delete('/goals/{goal}', [DashboardController::class, 'destroyGoal'])->name('.goals.destroy');
    Route::post('/ai-coach', [DashboardController::class, 'askAiCoach'])->name('.ai-coach');
});

// Internal Nginx auth_request endpoint for SSE proxy (zero PHP-FPM worker lock)
Route::get('/internal/auth-check-owner', function (\Illuminate\Http\Request $request, \App\Services\Security\OwnerSecurityService $sec) {
    if ($request->session()->get('rois_owner_authenticated') !== true) {
        return response()->noContent(401);
    }
    if ($sec->isTwoFactorEnabled() && $request->session()->get('rois_owner_2fa_verified') !== true) {
        return response()->noContent(401);
    }
    return response()->noContent(200);
})->name('internal.auth-check-owner');

// RFC-001 Owner Fortress: 2FA, Sudo Mode, Sessions, ICS Rotation & SSO Launch
Route::middleware([OwnerAuthMiddleware::class])->group(function (): void {
    Route::get('/2fa', [OwnerSecurityController::class, 'showTwoFactorChallenge'])->name('2fa.challenge');
    Route::post('/2fa', [OwnerSecurityController::class, 'verifyTwoFactorChallenge'])->name('2fa.verify');
    Route::post('/security/sudo-confirm', [OwnerSecurityController::class, 'confirmSudo'])->name('security.sudo.confirm');
});

Route::middleware([OwnerAuthMiddleware::class, EnsureOwnerTwoFactor::class])->group(function (): void {
    Route::post('/sso/launch/{target}', [SsoLaunchController::class, 'launch'])->name('sso.launch');

    Route::prefix('security')->name('security.')->group(function (): void {
        Route::post('/2fa/setup', [OwnerSecurityController::class, 'setupTwoFactor'])->name('2fa.setup');
        Route::post('/2fa/confirm', [OwnerSecurityController::class, 'confirmTwoFactor'])->name('2fa.confirm');
        Route::get('/sessions', [OwnerSecurityController::class, 'sessions'])->name('sessions');

        Route::middleware([EnsureSudoMode::class])->group(function (): void {
            Route::post('/2fa/disable', [OwnerSecurityController::class, 'disableTwoFactor'])->name('2fa.disable');
            Route::delete('/sessions/revoke/{id}', [OwnerSecurityController::class, 'revokeSession'])->name('sessions.revoke');
            Route::post('/sessions/revoke-others', [OwnerSecurityController::class, 'revokeOtherSessions'])->name('sessions.revoke-others');
            Route::post('/ics/rotate', [OwnerSecurityController::class, 'rotateIcsToken'])->name('ics.rotate');
        });
    });

    Route::prefix('command/api')->name('command.api.')->group(function (): void {
        Route::get('/overview', [CommandActionController::class, 'overview'])->name('overview');
        Route::get('/docker/logs', [CommandActionController::class, 'dockerLogs'])->name('docker.logs');
        Route::post('/incidents/{id}/{action}', [CommandActionController::class, 'decideIncident'])->name('incidents.decide');

        Route::middleware([EnsureSudoMode::class])->group(function (): void {
            Route::post('/ban', [CommandActionController::class, 'ban'])->name('ban');
            Route::post('/unban', [CommandActionController::class, 'unban'])->name('unban');
            Route::post('/docker/restart', [CommandActionController::class, 'dockerRestart'])->name('docker.restart');
            Route::post('/backup/run', [CommandActionController::class, 'runBackup'])->name('backup.run');
            Route::post('/approvals/{id}/{decision}', [CommandActionController::class, 'decideApproval'])->name('approvals.decide');
        });
    });
});

// RFC-001 Command Center Pages & Personal OS Clean Alias Routes
Route::middleware([OwnerAuthMiddleware::class, EnsureOwnerTwoFactor::class])->prefix('command')->name('command.')->group(function (): void {
    Route::get('/', [CommandPageController::class, 'overview'])->name('overview');
    Route::get('/vps', [CommandPageController::class, 'vps'])->name('vps');
    Route::get('/security', [CommandPageController::class, 'security'])->name('security');
    Route::get('/ops', [CommandPageController::class, 'ops'])->name('ops');
});

Route::middleware([OwnerAuthMiddleware::class])->group(function (): void {
    Route::get('/academic', fn () => redirect()->route('dashboard', ['tab' => 'tasks']))->name('personal.academic');
    Route::get('/finance', fn () => redirect()->route('dashboard', ['tab' => 'cashflows']))->name('personal.finance');
    Route::get('/life', fn () => redirect()->route('dashboard', ['tab' => 'betta']))->name('personal.life');
    Route::get('/ai-coach', fn () => redirect()->route('dashboard', ['tab' => 'goals']))->name('personal.ai-coach');
});
