<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ControlPlane\HmacSignatureService;
use App\Services\ControlPlane\SecurityAlertNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GeneralIngestController extends Controller
{
    protected function authorizeIngest(Request $request): bool
    {
        $expected = trim((string) config('services.general.ingest_token'));
        $provided = trim((string) $request->header('X-General-Token', ''));
        return $expected !== '' && $provided !== '' && hash_equals($expected, $provided);
    }

    protected function resolveNodeId(string $name, array $meta = []): int
    {
        $now = now('Asia/Jakarta');
        $existing = DB::table('sys_nodes')->where('name', $name)->first(['id']);
        $data = [
            'hostname' => isset($meta['hostname']) ? mb_substr((string) $meta['hostname'], 0, 128) : null,
            'ip_address' => isset($meta['ip_address']) ? mb_substr((string) $meta['ip_address'], 0, 45) : null,
            'os_info' => isset($meta['os_info']) ? mb_substr((string) $meta['os_info'], 0, 128) : null,
            'status' => 'online',
            'last_seen_at' => $now,
            'updated_at' => $now,
        ];
        if (isset($meta['meta_json'])) $data['meta_json'] = json_encode($meta['meta_json']);
        if ($existing) {
            DB::table('sys_nodes')->where('id', $existing->id)->update(array_filter($data, fn ($v) => $v !== null));
            return (int) $existing->id;
        }
        $data['name'] = $name;
        $data['created_at'] = $now;
        return (int) DB::table('sys_nodes')->insertGetId($data);
    }

    protected function syncThresholdIncident(int $nodeId, string $source, string $title, bool $triggered, string $details, SecurityAlertNotifier $notifier): bool
    {
        $open = DB::table('sys_incidents')->where('node_id', $nodeId)->where('source', $source)->whereIn('status', ['open', 'acked'])->first(['id']);
        $now = now('Asia/Jakarta');
        if ($triggered && ! $open) {
            DB::table('sys_incidents')->insert([
                'node_id' => $nodeId, 'source' => $source, 'severity' => 'critical',
                'title' => $title, 'details' => $details, 'status' => 'open',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $notifier->notify($title, [$details]);
            return true;
        }
        if (! $triggered && $open) {
            DB::table('sys_incidents')->where('id', $open->id)->update(['status' => 'resolved', 'resolved_at' => $now, 'updated_at' => $now]);
        }
        return false;
    }

    public function metrics(Request $request, SecurityAlertNotifier $notifier): JsonResponse
    {
        if (! $this->authorizeIngest($request)) return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        $v = $request->validate([
            'node' => ['required', 'string', 'max:64'],
            'hostname' => ['nullable', 'string', 'max:128'],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'os_info' => ['nullable', 'string', 'max:128'],
            'cpu_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'ram_used_mb' => ['required', 'integer', 'min:0'],
            'ram_total_mb' => ['required', 'integer', 'min:1'],
            'disk_used_gb' => ['required', 'numeric', 'min:0'],
            'disk_total_gb' => ['required', 'numeric', 'min:0.1'],
            'load_1m' => ['nullable', 'numeric', 'min:0'],
            'net_rx_kb' => ['nullable', 'integer', 'min:0'],
            'net_tx_kb' => ['nullable', 'integer', 'min:0'],
            'docker_running' => ['nullable', 'integer', 'min:0', 'max:255'],
            'docker_total' => ['nullable', 'integer', 'min:0', 'max:255'],
            'meta_json' => ['nullable', 'array'],
        ]);
        $nodeId = $this->resolveNodeId($v['node'], $v);
        DB::table('sys_metric_snapshots')->insert([
            'node_id' => $nodeId, 'cpu_pct' => round((float) $v['cpu_pct'], 2),
            'ram_used_mb' => (int) $v['ram_used_mb'], 'ram_total_mb' => (int) $v['ram_total_mb'],
            'disk_used_gb' => round((float) $v['disk_used_gb'], 2), 'disk_total_gb' => round((float) $v['disk_total_gb'], 2),
            'load_1m' => round((float) ($v['load_1m'] ?? 0), 2),
            'net_rx_kb' => (int) ($v['net_rx_kb'] ?? 0), 'net_tx_kb' => (int) ($v['net_tx_kb'] ?? 0),
            'docker_running' => (int) ($v['docker_running'] ?? 0), 'docker_total' => (int) ($v['docker_total'] ?? 0),
            'recorded_at' => now('Asia/Jakarta'),
        ]);
        $ramPct = ((int) $v['ram_used_mb'] / max(1, (int) $v['ram_total_mb'])) * 100.0;
        $diskPct = ((float) $v['disk_used_gb'] / max(0.1, (float) $v['disk_total_gb'])) * 100.0;
        $opened = 0;
        if ($this->syncThresholdIncident($nodeId, 'cpu_high', "CPU Tinggi di {$v['node']}", (float) $v['cpu_pct'] > 85.0, "CPU {$v['cpu_pct']}% > 85%", $notifier)) $opened++;
        if ($this->syncThresholdIncident($nodeId, 'ram_high', "RAM Tinggi di {$v['node']}", $ramPct > 90.0, sprintf('RAM %.1f%% > 90%%', $ramPct), $notifier)) $opened++;
        if ($this->syncThresholdIncident($nodeId, 'disk_high', "Disk Hampir Penuh di {$v['node']}", $diskPct > 88.0, sprintf('Disk %.1f%% > 88%%', $diskPct), $notifier)) $opened++;
        return response()->json(['ok' => true, 'node_id' => $nodeId, 'incidents_opened' => $opened]);
    }

    public function security(Request $request, SecurityAlertNotifier $notifier): JsonResponse
    {
        if (! $this->authorizeIngest($request)) return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        $v = $request->validate([
            'node' => ['required', 'string', 'max:64'],
            'events' => ['required', 'array', 'max:200'],
            'events.*.source' => ['required', Rule::in(['ssh_fail2ban', 'nginx_scanner', 'ufw_drop', 'resource_anomaly'])],
            'events.*.severity' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'events.*.attacker_ip' => ['required', 'string', 'max:45'],
            'events.*.target_path' => ['nullable', 'string', 'max:255'],
            'events.*.hit_count' => ['nullable', 'integer', 'min:1'],
            'events.*.action_taken' => ['nullable', 'string', 'max:100'],
            'events.*.is_banned' => ['nullable', 'boolean'],
            'events.*.raw_excerpt' => ['nullable', 'string', 'max:1000'],
        ]);
        $nodeId = $this->resolveNodeId($v['node']);
        $now = now('Asia/Jakarta');
        $rows = []; $crit = 0;
        foreach ($v['events'] as $ev) {
            if ($ev['severity'] === 'critical') $crit++;
            $rows[] = [
                'node_id' => $nodeId, 'source' => $ev['source'], 'severity' => $ev['severity'],
                'attacker_ip' => mb_substr($ev['attacker_ip'], 0, 45),
                'target_path' => isset($ev['target_path']) ? mb_substr((string) $ev['target_path'], 0, 255) : null,
                'hit_count' => (int) ($ev['hit_count'] ?? 1),
                'action_taken' => mb_substr((string) ($ev['action_taken'] ?? 'logged'), 0, 100),
                'is_banned' => (bool) ($ev['is_banned'] ?? false),
                'raw_excerpt' => isset($ev['raw_excerpt']) ? mb_substr((string) $ev['raw_excerpt'], 0, 1000) : null,
                'detected_at' => $now,
            ];
        }
        if ($rows) DB::table('sys_security_events')->insert($rows);
        if ($crit > 0) $notifier->notify("Security Radar: {$crit} event CRITICAL di {$v['node']}", ['Batch: '.count($rows)]);
        return response()->json(['ok' => true, 'inserted' => count($rows), 'critical' => $crit]);
    }

    public function ai(Request $request): JsonResponse
    {
        if (! $this->authorizeIngest($request)) return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        $v = $request->validate([
            'provider' => ['required', 'string', 'max:64'],
            'active_keys' => ['required', 'integer', 'min:0'],
            'cooldown_keys' => ['required', 'integer', 'min:0'],
            'failed_keys' => ['nullable', 'integer', 'min:0'],
            'details_json' => ['nullable', 'array'],
        ]);
        DB::table('sys_ai_router_logs')->insert([
            'provider' => $v['provider'], 'active_keys' => (int) $v['active_keys'],
            'cooldown_keys' => (int) $v['cooldown_keys'], 'failed_keys' => (int) ($v['failed_keys'] ?? 0),
            'details_json' => json_encode($v['details_json'] ?? []), 'recorded_at' => now('Asia/Jakarta'),
        ]);
        return response()->json(['ok' => true]);
    }

    public function cron(Request $request, SecurityAlertNotifier $notifier): JsonResponse
    {
        if (! $this->authorizeIngest($request)) return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        $v = $request->validate([
            'node' => ['required', 'string', 'max:64'],
            'job_name' => ['required', 'string', 'max:100'],
            'status' => ['required', Rule::in(['success', 'failed', 'timeout'])],
            'duration_ms' => ['nullable', 'integer', 'min:0'],
            'output_excerpt' => ['nullable', 'string', 'max:2000'],
        ]);
        $nodeId = $this->resolveNodeId($v['node']);
        DB::table('sys_cron_runs')->insert([
            'node_id' => $nodeId, 'job_name' => $v['job_name'], 'status' => $v['status'],
            'duration_ms' => (int) ($v['duration_ms'] ?? 0),
            'output_excerpt' => isset($v['output_excerpt']) ? mb_substr((string) $v['output_excerpt'], 0, 2000) : null,
            'ran_at' => now('Asia/Jakarta'),
        ]);
        if ($v['status'] !== 'success') $notifier->notify("Cron Gagal: {$v['job_name']}", ["Node: {$v['node']}", "Status: {$v['status']}"]);
        return response()->json(['ok' => true]);
    }

    public function services(Request $request, SecurityAlertNotifier $notifier): JsonResponse
    {
        if (! $this->authorizeIngest($request)) return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        $v = $request->validate([
            'checks' => ['required', 'array', 'max:50'],
            'checks.*.service_name' => ['required', 'string', 'max:64'],
            'checks.*.target_url' => ['required', 'string', 'max:255'],
            'checks.*.status' => ['required', Rule::in(['up', 'degraded', 'down'])],
            'checks.*.http_code' => ['nullable', 'integer', 'min:0', 'max:599'],
            'checks.*.latency_ms' => ['nullable', 'integer', 'min:0'],
            'checks.*.error_message' => ['nullable', 'string', 'max:255'],
        ]);
        $now = now('Asia/Jakarta');
        $rows = []; $down = [];
        foreach ($v['checks'] as $chk) {
            if ($chk['status'] === 'down') $down[] = $chk['service_name'];
            $rows[] = [
                'service_name' => mb_substr($chk['service_name'], 0, 64),
                'target_url' => mb_substr($chk['target_url'], 0, 255),
                'status' => $chk['status'], 'http_code' => $chk['http_code'] ?? null,
                'latency_ms' => $chk['latency_ms'] ?? null,
                'error_message' => isset($chk['error_message']) ? mb_substr((string) $chk['error_message'], 0, 255) : null,
                'checked_at' => $now,
            ];
        }
        if ($rows) DB::table('sys_service_checks')->insert($rows);
        if ($down) $notifier->notify('Service Down Terdeteksi', ['Service: '.implode(', ', $down)]);
        return response()->json(['ok' => true, 'inserted' => count($rows), 'down' => $down]);
    }

    public function externalAuth(Request $request, HmacSignatureService $hmac, SecurityAlertNotifier $notifier): JsonResponse
    {
        if (! $hmac->verify($request, (string) config('services.general.webhook_secret', ''), 60)) {
            return response()->json(['ok' => false, 'message' => 'Invalid HMAC signature'], 401);
        }
        $v = $request->validate([
            'app_name' => ['required', Rule::in(['rois-os', 'rok-db', 'email-aja'])],
            'user_email' => ['required', 'string', 'max:191'],
            'user_role' => ['nullable', 'string', 'max:32'],
            'event_type' => ['required', Rule::in(['login_success', 'login_failed', 'sso_handoff', 'lockout', 'logout', '2fa_failed'])],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'user_agent' => ['nullable', 'string', 'max:255'],
            'meta_json' => ['nullable', 'array'],
        ]);
        $ip = mb_substr((string) ($v['ip_address'] ?? $request->ip() ?? ''), 0, 45);
        DB::table('sys_auth_audits')->insert([
            'app_name' => $v['app_name'], 'user_email' => mb_substr($v['user_email'], 0, 191),
            'user_role' => isset($v['user_role']) ? mb_substr((string) $v['user_role'], 0, 32) : null,
            'event_type' => $v['event_type'], 'ip_address' => $ip,
            'user_agent' => mb_substr((string) ($v['user_agent'] ?? ''), 0, 255),
            'meta_json' => json_encode($v['meta_json'] ?? []), 'created_at' => now('Asia/Jakarta'),
        ]);
        if (in_array($v['event_type'], ['login_failed', '2fa_failed'], true) && $ip !== '') {
            $fails = DB::table('sys_auth_audits')->where('ip_address', $ip)->whereIn('event_type', ['login_failed', '2fa_failed'])->where('created_at', '>=', now('Asia/Jakarta')->subMinutes(10))->count();
            if ($fails >= 3) $notifier->notify("Auth Alert: {$fails}x gagal login ({$v['app_name']})", ["IP: {$ip}", "User: {$v['user_email']}"]);
        }
        return response()->json(['ok' => true]);
    }

    public function backup(Request $request, SecurityAlertNotifier $notifier): JsonResponse
    {
        if (! $this->authorizeIngest($request)) return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        $v = $request->validate([
            'node' => ['required', 'string', 'max:64'],
            'target_name' => ['required', 'string', 'max:64'],
            'size_mb' => ['required', 'numeric', 'min:0'],
            'checksum_sha256' => ['required', 'string', 'max:64'],
            'integrity_status' => ['required', Rule::in(['verified', 'corrupted', 'missing'])],
            'offsite_failed' => ['nullable', 'boolean'],
        ]);
        $nodeId = $this->resolveNodeId($v['node']);
        DB::table('sys_backup_logs')->insert([
            'node_id' => $nodeId,
            'target_name' => mb_substr($v['target_name'], 0, 64),
            'size_mb' => round((float) $v['size_mb'], 2),
            'checksum_sha256' => mb_substr($v['checksum_sha256'], 0, 64),
            'integrity_status' => $v['integrity_status'],
            'backed_up_at' => now('Asia/Jakarta'),
        ]);
        if ($v['integrity_status'] !== 'verified' || ! empty($v['offsite_failed'])) {
            $notifier->notify("Backup Warning ({$v['target_name']})", [
                "Integrity: {$v['integrity_status']}",
                ! empty($v['offsite_failed']) ? 'Offsite R2 upload gagal' : 'Cek integritas arsip',
            ]);
        }
        return response()->json(['ok' => true]);
    }
}
