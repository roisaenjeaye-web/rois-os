<?php
namespace App\Http\Controllers;

use App\Services\ControlPlane\RoisAgentClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class CommandActionController extends Controller
{
    protected function logAction(Request $request, string $type, string $target, array $payload, string $status): void
    {
        try {
            DB::table('sys_admin_actions')->insert([
                'actor_email' => (string) $request->session()->get('rois_owner_username', 'owner'),
                'action_type' => $type,
                'target' => mb_substr($target, 0, 191),
                'payload_json' => json_encode($payload),
                'result_status' => $status,
                'ip_address' => mb_substr((string) ($request->ip() ?? ''), 0, 45),
                'created_at' => now('Asia/Jakarta'),
            ]);
        } catch (Throwable) {}
    }

    public function overview(RoisAgentClient $agent): JsonResponse
    {
        try { $snapshot = $agent->snapshot(); } catch (Throwable $e) { $snapshot = ['error' => $e->getMessage()]; }
        return response()->json([
            'ok' => true, 'snapshot' => $snapshot,
            'metrics' => DB::table('sys_metric_snapshots')->orderByDesc('id')->limit(60)->get(),
            'incidents' => DB::table('sys_incidents')->orderByDesc('id')->limit(25)->get(),
            'security' => DB::table('sys_security_events')->orderByDesc('id')->limit(50)->get(),
            'auth_audits' => DB::table('sys_auth_audits')->orderByDesc('id')->limit(50)->get(),
            'services' => DB::table('sys_service_checks as s')->whereIn('s.id', fn ($q) => $q->selectRaw('MAX(id)')->from('sys_service_checks')->groupBy('service_name'))->get(),
            'cron_runs' => DB::table('sys_cron_runs')->orderByDesc('id')->limit(30)->get(),
            'backups' => DB::table('sys_backup_logs')->orderByDesc('id')->limit(20)->get(),
            'approvals' => DB::table('sys_approvals')->orderByDesc('id')->limit(25)->get(),
        ]);
    }

    public function ban(Request $request, RoisAgentClient $agent): JsonResponse
    {
        $v = $request->validate([
            'ip' => ['required', 'ip'],
            'jail' => ['required', 'string', 'in:sshd,nginx-botsearch-rois,nginx-auth-burst'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        try {
            $res = $agent->ban($v['ip'], $v['jail'], (string) ($v['reason'] ?? 'manual'), $request->ip());
            $this->logAction($request, 'ban_ip', "{$v['jail']}:{$v['ip']}", $v, 'success');
            $nodeId = DB::table('sys_nodes')->orderByDesc('last_seen_at')->value('id');
            if ($nodeId) {
                DB::table('sys_security_events')->insert([
                    'node_id' => $nodeId, 'source' => $v['jail'] === 'sshd' ? 'ssh_fail2ban' : 'nginx_scanner',
                    'severity' => 'high', 'attacker_ip' => $v['ip'], 'hit_count' => 1,
                    'action_taken' => "manual_ban:{$v['jail']}", 'is_banned' => true,
                    'raw_excerpt' => (string) ($v['reason'] ?? 'manual ban'), 'detected_at' => now('Asia/Jakarta'),
                ]);
            }
            return response()->json(['ok' => true, 'result' => $res]);
        } catch (Throwable $e) {
            $this->logAction($request, 'ban_ip', "{$v['jail']}:{$v['ip']}", ['error' => $e->getMessage()], 'failed');
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function unban(Request $request, RoisAgentClient $agent): JsonResponse
    {
        $v = $request->validate([
            'ip' => ['required', 'ip'],
            'jail' => ['nullable', 'string', 'in:all,sshd,nginx-botsearch-rois,nginx-auth-burst'],
        ]);
        $jail = $v['jail'] ?? 'all';
        try {
            $res = $agent->unban($v['ip'], $jail);
            $this->logAction($request, 'unban_ip', "{$jail}:{$v['ip']}", $v, 'success');
            return response()->json(['ok' => true, 'result' => $res]);
        } catch (Throwable $e) {
            $this->logAction($request, 'unban_ip', "{$jail}:{$v['ip']}", ['error' => $e->getMessage()], 'failed');
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function dockerRestart(Request $request, RoisAgentClient $agent): JsonResponse
    {
        $v = $request->validate(['container' => ['required', 'string', 'in:web1-rok-db,web2-rois-os,9router']]);
        try {
            $res = $agent->restartDocker($v['container']);
            $this->logAction($request, 'docker_restart', $v['container'], $v, 'success');
            return response()->json(['ok' => true, 'result' => $res]);
        } catch (Throwable $e) {
            $this->logAction($request, 'docker_restart', $v['container'], ['error' => $e->getMessage()], 'failed');
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function dockerLogs(Request $request, RoisAgentClient $agent): JsonResponse
    {
        $v = $request->validate(['container' => ['required', 'string', 'in:web1-rok-db,web2-rois-os,9router'], 'lines' => ['nullable', 'integer', 'min:10', 'max:500']]);
        try {
            return response()->json(['ok' => true, 'data' => $agent->dockerLogs($v['container'], (int) ($v['lines'] ?? 100))]);
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function runBackup(Request $request, RoisAgentClient $agent): JsonResponse
    {
        try {
            $res = $agent->runBackup();
            $nodeId = DB::table('sys_nodes')->orderByDesc('last_seen_at')->value('id');
            if ($nodeId) {
                DB::table('sys_backup_logs')->insert([
                    'node_id' => $nodeId, 'target_name' => mb_substr((string) ($res['target_name'] ?? 'vps-backup'), 0, 64),
                    'size_mb' => (float) ($res['size_mb'] ?? 0), 'checksum_sha256' => mb_substr((string) ($res['sha256'] ?? ''), 0, 64),
                    'integrity_status' => in_array($res['integrity_status'] ?? '', ['verified', 'corrupted', 'missing'], true) ? $res['integrity_status'] : 'missing',
                    'backed_up_at' => now('Asia/Jakarta'),
                ]);
            }
            $this->logAction($request, 'backup_run', (string) ($res['target_name'] ?? 'vps-backup'), $res, 'success');
            return response()->json(['ok' => true, 'backup' => $res]);
        } catch (Throwable $e) {
            $this->logAction($request, 'backup_run', 'vps-backup', ['error' => $e->getMessage()], 'failed');
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function decideIncident(Request $request, int $id, string $action): JsonResponse
    {
        if (! in_array($action, ['ack', 'resolve'], true)) abort(400);
        $now = now('Asia/Jakarta');
        $upd = $action === 'ack' ? ['status' => 'acked', 'acked_at' => $now, 'updated_at' => $now] : ['status' => 'resolved', 'resolved_at' => $now, 'updated_at' => $now];
        DB::table('sys_incidents')->where('id', $id)->update($upd);
        $this->logAction($request, "incident_{$action}", (string) $id, $upd, 'success');
        return response()->json(['ok' => true, 'id' => $id, 'status' => $upd['status']]);
    }

    public function decideApproval(Request $request, int $id, string $decision): JsonResponse
    {
        if (! in_array($decision, ['approve', 'reject'], true)) abort(400);
        $now = now('Asia/Jakarta');
        $status = $decision === 'approve' ? 'approved' : 'rejected';
        DB::table('sys_approvals')->where('id', $id)->where('status', 'pending')->update([
            'status' => $status, 'decided_by_email' => (string) $request->session()->get('rois_owner_username', 'owner'),
            'decided_at' => $now, 'updated_at' => $now,
        ]);
        $this->logAction($request, "approval_{$decision}", (string) $id, ['status' => $status], 'success');
        return response()->json(['ok' => true, 'id' => $id, 'status' => $status]);
    }
}
