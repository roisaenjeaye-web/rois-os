<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BettaSchedule;
use App\Models\ClassSchedule;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class InternalControlSummaryController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $expected = trim((string) config('services.general.internal_token'));
        $provided = trim((string) $request->header('X-Internal-Token', ''));
        if ($expected === '' || $provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }

        $since24h = now('Asia/Jakarta')->subHours(24);
        $node = DB::table('sys_nodes')->orderByDesc('last_seen_at')->first();
        $latestMetrics = $node ? DB::table('sys_metric_snapshots')->where('node_id', $node->id)->orderByDesc('id')->first() : null;
        $openIncidents = DB::table('sys_incidents')->whereIn('status', ['open', 'acked'])->orderByDesc('id')->limit(10)->get();
        $security24h = [
            'total' => DB::table('sys_security_events')->where('detected_at', '>=', $since24h)->count(),
            'critical' => DB::table('sys_security_events')->where('detected_at', '>=', $since24h)->where('severity', 'critical')->count(),
            'banned' => DB::table('sys_security_events')->where('detected_at', '>=', $since24h)->where('is_banned', true)->count(),
        ];
        $authFails24h = DB::table('sys_auth_audits')
            ->select('app_name', DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', $since24h)
            ->whereIn('event_type', ['login_failed', '2fa_failed', 'lockout'])
            ->groupBy('app_name')->pluck('total', 'app_name');
        $latestServices = DB::table('sys_service_checks as s')
            ->whereIn('s.id', fn ($q) => $q->selectRaw('MAX(id)')->from('sys_service_checks')->groupBy('service_name'))
            ->get(['service_name', 'status', 'http_code', 'latency_ms', 'checked_at']);
        $latestAi = DB::table('sys_ai_router_logs')->orderByDesc('id')->first();
        $personalToday = [
            'open_tasks' => Task::query()->whereNotIn('status', ['done', 'completed', 'selesai'])->count(),
            'due_betta' => BettaSchedule::query()->where('is_active', true)->count(),
            'classes_today' => ClassSchedule::query()->where('is_active', true)->where('day_of_week', now('Asia/Jakarta')->dayOfWeekIso)->count(),
        ];
        $rokSummary = null;
        $rokUrl = trim((string) config('services.rok_db.summary_url'));
        $rokSecret = trim((string) config('services.rok_db.secret'));
        if ($rokUrl !== '' && $rokSecret !== '') {
            try {
                $resp = Http::withHeaders(['X-Bot-Secret' => $rokSecret])->connectTimeout(2)->timeout(3)->get($rokUrl);
                if ($resp->successful()) $rokSummary = $resp->json();
            } catch (Throwable) {}
        }

        return response()->json([
            'ok' => true,
            'generated_at' => now('Asia/Jakarta')->toIso8601String(),
            'node' => $node,
            'latest_metrics' => $latestMetrics,
            'open_incidents' => $openIncidents,
            'security_24h' => $security24h,
            'auth_failed_24h' => $authFails24h,
            'services' => $latestServices,
            'ai_router' => $latestAi,
            'personal_today' => $personalToday,
            'rok_db' => $rokSummary,
        ]);
    }
}
