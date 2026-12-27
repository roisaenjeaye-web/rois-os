<?php
namespace App\Services\ControlPlane;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RoisAgentClient
{
    protected function request(?string $adminIp = null)
    {
        $base = rtrim((string) config('services.rois_agent.url', 'http://host.docker.internal:18091'), '/');
        $secret = (string) config('services.rois_agent.secret', '');
        if ($secret === '') {
            throw new RuntimeException('ROIS_AGENT_SECRET is not configured.');
        }
        $headers = ['X-Agent-Secret' => $secret];
        if ($adminIp) {
            $headers['X-Admin-IP'] = $adminIp;
        }
        return Http::baseUrl($base)->withHeaders($headers)->acceptJson()->connectTimeout(3)->timeout(15);
    }

    public function snapshot(): array
    {
        $res = $this->request()->get('/v1/snapshot');
        if (! $res->successful()) throw new RuntimeException("rois-agent snapshot failed ({$res->status()})");
        return (array) $res->json();
    }

    public function ban(string $ip, string $jail, string $reason, ?string $adminIp = null): array
    {
        $res = $this->request($adminIp)->post('/v1/actions/ban', compact('ip', 'jail', 'reason'));
        if (! $res->successful()) throw new RuntimeException("Ban rejected ({$res->status()}): ".($res->json('detail') ?: $res->body()));
        return (array) $res->json();
    }

    public function unban(string $ip, string $jail = 'all'): array
    {
        $res = $this->request()->post('/v1/actions/unban', compact('ip', 'jail'));
        if (! $res->successful()) throw new RuntimeException("Unban rejected ({$res->status()}): ".($res->json('detail') ?: $res->body()));
        return (array) $res->json();
    }

    public function restartDocker(string $container): array
    {
        $res = $this->request()->timeout(35)->post('/v1/actions/docker/restart', compact('container'));
        if (! $res->successful()) throw new RuntimeException("Docker restart failed ({$res->status()}): ".($res->json('detail') ?: $res->body()));
        return (array) $res->json();
    }

    public function dockerLogs(string $container, int $lines = 100): array
    {
        $res = $this->request()->get('/v1/actions/docker/logs', ['container' => $container, 'lines' => max(10, min(500, $lines))]);
        if (! $res->successful()) throw new RuntimeException("Docker logs failed ({$res->status()}): ".($res->json('detail') ?: $res->body()));
        return (array) $res->json();
    }

    public function runBackup(): array
    {
        $res = $this->request()->timeout(120)->post('/v1/actions/backup/run');
        if (! $res->successful()) throw new RuntimeException("Backup failed ({$res->status()}): ".($res->json('detail') ?: $res->body()));
        return (array) $res->json();
    }
}
