@extends('layouts.command')
@section('title', 'VPS & Docker — ROIS-OS')
@section('page_title', 'VPS & Docker')

@section('cmd_content')
<div class="mb-4">
    <h1 class="m-0 text-xl font-bold">VPS Telemetry &amp; Docker Matrix</h1>
    <p class="m-0 mt-0.5 text-xs text-[var(--rois-text-muted)]">Node: <span class="rois-num">{{ $node->hostname ?? 'vps-main' }}</span> · {{ $node->os_info ?? 'Ubuntu 24.04' }} · Restart container dilindungi Sudo.</p>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <div class="rois-card"><div class="text-xs text-[var(--rois-text-muted)]">CPU Total</div><div id="vCpu" class="text-xl font-bold rois-num mt-1">{{ $snapshot['cpu']['total_pct'] ?? 0 }}%</div><div id="vCores" class="text-[11px] text-[var(--rois-text-subtle)] rois-num mt-1">Cores: {{ implode('% / ', $snapshot['cpu']['per_core'] ?? []) }}%</div></div>
    <div class="rois-card"><div class="text-xs text-[var(--rois-text-muted)]">RAM / Swap</div><div id="vRam" class="text-xl font-bold rois-num mt-1">{{ $snapshot['memory']['used_mb'] ?? 0 }} / {{ $snapshot['memory']['total_mb'] ?? 0 }} MB</div><div id="vSwap" class="text-[11px] text-[var(--rois-text-subtle)] rois-num mt-1">Swap: {{ $snapshot['memory']['swap_used_mb'] ?? 0 }} MB</div></div>
    <div class="rois-card"><div class="text-xs text-[var(--rois-text-muted)]">Disk (/)</div><div id="vDisk" class="text-xl font-bold rois-num mt-1">{{ $snapshot['disk']['used_gb'] ?? 0 }} / {{ $snapshot['disk']['total_gb'] ?? 0 }} GB</div><div id="vDiskPct" class="text-[11px] text-[var(--rois-text-subtle)] rois-num mt-1">{{ $snapshot['disk']['used_pct'] ?? 0 }}% used</div></div>
    <div class="rois-card"><div class="text-xs text-[var(--rois-text-muted)]">Network</div><div id="vNet" class="text-xl font-bold rois-num mt-1">{{ $snapshot['network']['rx_kbps'] ?? 0 }} KB/s</div><div id="vTx" class="text-[11px] text-[var(--rois-text-subtle)] rois-num mt-1">TX: {{ $snapshot['network']['tx_kbps'] ?? 0 }} KB/s</div></div>
</div>

<div class="rois-card">
    <h2 class="m-0 mb-3 text-sm font-bold">Docker Containers</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="border-b border-[var(--rois-border)] text-[var(--rois-text-muted)]">
                    <th class="py-2 pr-3">Container</th>
                    <th class="py-2 pr-3">State</th>
                    <th class="py-2 pr-3">Uptime</th>
                    <th class="py-2 pr-3">CPU</th>
                    <th class="py-2 pr-3">Memory</th>
                    <th class="py-2 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody id="dockerTbody">
                @foreach(($snapshot['containers'] ?? []) as $c)
                <tr class="border-b border-[var(--rois-border)]">
                    <td class="py-2.5 pr-3 font-semibold rois-mono">{{ $c['name'] }}</td>
                    <td class="py-2.5 pr-3"><span class="rois-badge {{ $c['state'] === 'running' ? 'rois-badge-ok' : 'rois-badge-danger' }}">{{ $c['state'] }}</span></td>
                    <td class="py-2.5 pr-3 rois-num">{{ gmdate('H:i:s', (int)$c['uptime_sec']) }}</td>
                    <td class="py-2.5 pr-3 rois-num">{{ $c['cpu_pct'] }}%</td>
                    <td class="py-2.5 pr-3 rois-num">{{ $c['mem_mb'] }} MB</td>
                    <td class="py-2.5 text-right whitespace-nowrap">
                        <button type="button" onclick="openDockerLogs('{{ $c['name'] }}')" class="rois-btn rois-btn-sm mr-1">Logs</button>
                        <button type="button" onclick="restartContainer('{{ $c['name'] }}')" class="rois-btn rois-btn-sm rois-btn-danger">Restart</button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
async function openDockerLogs(name) {
    roisOpenDrawer(`Logs: ${name}`, '<div class="rois-skeleton h-40 w-full"></div>');
    const r = await roisFetch(`/command/api/docker/logs?container=${encodeURIComponent(name)}&lines=120`);
    const d = await r.json();
    if (!r.ok || !d.ok) { roisOpenDrawer(`Logs: ${name}`, `<div class="text-[var(--rois-danger-text)]">${d.message || 'Gagal memuat logs'}</div>`); return; }
    const esc = (s) => s.replace(/[&<>]/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;'}[m]));
    roisOpenDrawer(`Logs: ${name}`, `<pre class="rois-mono text-[11px] leading-relaxed p-3 rounded-lg overflow-x-auto" style="background:var(--rois-bg);border:1px solid var(--rois-border);">${esc((d.data?.lines || []).join('\n') || '(kosong)')}</pre>`);
}
async function restartContainer(name) {
    openConfirmDialog(`Restart container ${name}? Layanan sempat berhenti 2–5 detik.`, async () => {
    const r = await roisFetch('/command/api/docker/restart', { method: 'POST', body: { container: name } });
    const d = await r.json();
    if (r.ok && d.ok) roisToast(`${name} berhasil di-restart`, 'ok');
    else roisToast(d.message || 'Restart gagal', 'err');
    }, 'Restart Container');
}
window.roisStream.subscribe((d) => {
    document.getElementById('vCpu').textContent = (d.cpu?.total_pct ?? 0) + '%';
    document.getElementById('vCores').textContent = 'Cores: ' + (d.cpu?.per_core || []).join('% / ') + '%';
    document.getElementById('vRam').textContent = `${d.memory?.used_mb ?? 0} / ${d.memory?.total_mb ?? 0} MB`;
    document.getElementById('vSwap').textContent = `Swap: ${d.memory?.swap_used_mb ?? 0} MB`;
    document.getElementById('vDisk').textContent = `${d.disk?.used_gb ?? 0} / ${d.disk?.total_gb ?? 0} GB`;
    document.getElementById('vDiskPct').textContent = `${d.disk?.used_pct ?? 0}% used`;
    document.getElementById('vNet').textContent = `${d.network?.rx_kbps ?? 0} KB/s`;
    document.getElementById('vTx').textContent = `TX: ${d.network?.tx_kbps ?? 0} KB/s`;
    if (Array.isArray(d.containers)) {
        document.getElementById('dockerTbody').innerHTML = d.containers.map(c => {
            const hrs = Math.floor(c.uptime_sec / 3600); const mins = Math.floor((c.uptime_sec % 3600) / 60);
            const cls = c.state === 'running' ? 'rois-badge-ok' : 'rois-badge-danger';
            return `<tr class="border-b border-[var(--rois-border)]">
                <td class="py-2.5 pr-3 font-semibold rois-mono">${c.name}</td>
                <td class="py-2.5 pr-3"><span class="rois-badge ${cls}">${c.state}</span></td>
                <td class="py-2.5 pr-3 rois-num">${hrs}j ${mins}m</td>
                <td class="py-2.5 pr-3 rois-num">${c.cpu_pct}%</td>
                <td class="py-2.5 pr-3 rois-num">${c.mem_mb} MB</td>
                <td class="py-2.5 text-right whitespace-nowrap">
                    <button type="button" onclick="openDockerLogs('${c.name}')" class="rois-btn rois-btn-sm mr-1">Logs</button>
                    <button type="button" onclick="restartContainer('${c.name}')" class="rois-btn rois-btn-sm rois-btn-danger">Restart</button>
                </td>
            </tr>`;
        }).join('');
    }
});
</script>
@endpush
