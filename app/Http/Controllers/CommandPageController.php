<?php

namespace App\Http\Controllers;

use App\Services\ControlPlane\RoisAgentClient;
use App\Services\Security\OwnerSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

class CommandPageController extends Controller
{
    public function overview(RoisAgentClient $agent): View
    {
        $since24h = now('Asia/Jakarta')->subHours(24);
        $latestMetrics = DB::table('sys_metric_snapshots')->orderByDesc('id')->first();
        $security24h = [
            'total' => DB::table('sys_security_events')->where('detected_at', '>=', $since24h)->count(),
            'critical' => DB::table('sys_security_events')->where('detected_at', '>=', $since24h)->where('severity', 'critical')->count(),
            'banned' => DB::table('sys_security_events')->where('detected_at', '>=', $since24h)->where('is_banned', true)->count(),
        ];
        $services = DB::table('sys_service_checks as s')
            ->whereIn('s.id', fn ($q) => $q->selectRaw('MAX(id)')->from('sys_service_checks')->groupBy('service_name'))
            ->get();
        $servicesUp = $services->where('status', 'up')->count();
        $ai = DB::table('sys_ai_router_logs')->orderByDesc('id')->first();
        $recentSecurity = DB::table('sys_security_events')->orderByDesc('id')->limit(8)->get();
        $recentAuth = DB::table('sys_auth_audits')->orderByDesc('id')->limit(8)->get();
        $metricHistory = DB::table('sys_metric_snapshots')->orderByDesc('id')->limit(60)->get()->reverse()->values();

        $activeBans = 0;
        try {
            $snap = $agent->snapshot();
            foreach (($snap['banned_ips'] ?? []) as $ips) {
                $activeBans += count((array) $ips);
            }
        } catch (Throwable) {}

        // Integrated Eco Hub RoK Business Snapshot (30s cached, graceful fallback)
        $rokSummary = Cache::remember('cmd_rok_summary_v1', 30, function () {
            $secret = trim((string) (config('services.rok.internal_secret') ?: env('BOT_CRON_SECRET', '')));
            if ($secret === '') {
                return null;
            }
            try {
                $res = Http::withHeaders(['X-Bot-Secret' => $secret])
                    ->connectTimeout(0.6)
                    ->timeout(1.2)
                    ->get('http://127.0.0.1:18081/api/internal/rok-summary');
                if ($res->successful() && ($res->json('ok') === true)) {
                    $d = $res->json();
                    return [
                        'kingdoms' => count((array) ($d['kingdoms'] ?? [])),
                        'accounts_aman' => (int) ($d['accounts_aman'] ?? 0),
                        'chars_aktif' => (int) ($d['chars_aktif'] ?? 0),
                        'pending_orders' => count((array) ($d['pending_orders'] ?? [])),
                    ];
                }
            } catch (Throwable) {}

            return null;
        });

        return view('command.overview', compact(
            'latestMetrics', 'security24h', 'activeBans', 'services', 'servicesUp',
            'ai', 'recentSecurity', 'recentAuth', 'metricHistory', 'rokSummary'
        ));
    }

    public function vps(RoisAgentClient $agent): View
    {
        $snapshot = null;
        try { $snapshot = $agent->snapshot(); } catch (Throwable) {}
        $node = DB::table('sys_nodes')->orderByDesc('last_seen_at')->first();

        return view('command.vps', compact('snapshot', 'node'));
    }

    public function security(Request $request, OwnerSecurityService $sec, RoisAgentClient $agent): View
    {
        $securityEvents = DB::table('sys_security_events')->orderByDesc('id')->limit(100)->get();
        $authAudits = DB::table('sys_auth_audits')->orderByDesc('id')->limit(100)->get();
        $bannedIps = [];
        try {
            $snap = $agent->snapshot();
            $bannedIps = (array) ($snap['banned_ips'] ?? []);
        } catch (Throwable) {}
        $twoFaEnabled = $sec->isTwoFactorEnabled();
        $sessions = $sec->listActiveSessions($request->session()->getId());
        $icsToken = $sec->getOrCreateIcsToken();
        $icsUrl = url('/api/calendar.ics').'?token='.$icsToken;

        return view('command.security', compact(
            'securityEvents', 'authAudits', 'bannedIps', 'twoFaEnabled', 'sessions', 'icsUrl'
        ));
    }

    public function ops(): View
    {
        $incidents = DB::table('sys_incidents')->orderByDesc('id')->limit(50)->get();
        $backups = DB::table('sys_backup_logs')->orderByDesc('id')->limit(30)->get();
        $approvals = DB::table('sys_approvals')->orderByDesc('id')->limit(50)->get();
        $cronRuns = DB::table('sys_cron_runs')->orderByDesc('id')->limit(50)->get();
        $services = DB::table('sys_service_checks as s')
            ->whereIn('s.id', fn ($q) => $q->selectRaw('MAX(id)')->from('sys_service_checks')->groupBy('service_name'))
            ->get();

        return view('command.ops', compact('incidents', 'backups', 'approvals', 'cronRuns', 'services'));
    }

    public function developer(): View
    {
        return view('command.developer');
    }

    public function openapi(): JsonResponse
    {
        return response()->json([
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'ROIS-OS Unified Ecosystem API',
                'version' => '3.2.0',
                'description' => 'Dokumentasi terpusat API rois-os, rok-db (terisolasi), dan 9Router internal gateway.',
            ],
            'paths' => [
                '/api/health' => ['get' => ['summary' => 'Health check publik minimal (rois-os & rok-db)']],
                '/command/api/overview' => ['get' => ['summary' => 'Ringkasan telemetri real-time (Owner Auth)']],
                '/command/api/docker/logs' => ['get' => ['summary' => 'Log container Docker (Owner Auth)']],
                '/command/api/openapi.json' => ['get' => ['summary' => 'Spesifikasi OpenAPI 3.0.3 (Owner Auth)']],
                '/command/api/export-json' => ['get' => ['summary' => 'Ekspor JSON portabilitas data rois-os (Owner Auth)']],
                '/api/calendar.ics' => ['get' => ['summary' => 'Feed kalender ICS bertoken']],
                '/api/telegram/webhook' => ['post' => ['summary' => 'Webhook bot Telegram owner']],
            ],
        ]);
    }

    public function exportJson(): JsonResponse
    {
        $tables = ['tasks', 'schedules', 'class_schedules', 'cashflows', 'trade_logs', 'goals', 'notes', 'lifestyle_logs', 'betta_schedules', 'kingdom_orders', 'attendances'];
        $payload = ['exported_at' => now('Asia/Jakarta')->toIso8601String(), 'service' => 'rois-os'];
        foreach ($tables as $t) {
            if (\Illuminate\Support\Facades\Schema::hasTable($t)) {
                $payload[$t] = DB::table($t)->get();
            }
        }

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="rois-os-export-'.now('Asia/Jakarta')->format('Ymd-His').'.json"',
        ]);
    }
}
