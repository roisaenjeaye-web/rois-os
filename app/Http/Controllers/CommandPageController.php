<?php
namespace App\Http\Controllers;

use App\Services\ControlPlane\RoisAgentClient;
use App\Services\Security\OwnerSecurityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        return view('command.overview', compact(
            'latestMetrics', 'security24h', 'activeBans', 'services', 'servicesUp',
            'ai', 'recentSecurity', 'recentAuth', 'metricHistory'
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
}
