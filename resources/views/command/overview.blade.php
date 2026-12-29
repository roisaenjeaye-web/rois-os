@extends('layouts.command')
@section('title', 'Command Overview — ROIS-OS')
@section('page_title', 'Overview')

@push('head-scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endpush

@section('cmd_content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div>
        <h1 class="m-0 text-xl font-bold">Command Center</h1>
        <p class="m-0 mt-0.5 text-xs text-[var(--rois-text-muted)]">Observabilitas VPS real-time, radar serangan, auth audit lintas app, &amp; SSO 1-klik.</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('command.vps') }}" class="rois-btn rois-btn-sm">Matrix Docker</a>
        <a href="{{ route('command.security') }}" class="rois-btn rois-btn-sm rois-btn-primary">Security Radar</a>
    </div>
</div>

{{-- Live Interactive VPS Architecture Topology --}}
<div id="vpsTopologyMap" class="rois-card mb-4">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div>
            <h2 class="m-0 text-sm font-bold">Live Infrastructure Topology</h2>
            <p class="m-0 text-[11px] text-[var(--rois-text-muted)]">Arsitektur 3 zona terisolasi &bull; aliran paket data real-time</p>
        </div>
        <span class="rois-badge rois-badge-ok">● 5 Nodes Online</span>
    </div>
    <svg viewBox="0 0 760 170" class="w-full h-auto max-h-44">
        <defs><linearGradient id="nodeBg" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#1e1b4b"/><stop offset="100%" stop-color="#111114"/></linearGradient></defs>
        <path class="topo-flow-line" d="M120 85 L270 42" stroke="#6366f1" stroke-width="2" fill="none"/>
        <path class="topo-flow-line" d="M120 85 L270 128" stroke="#f59e0b" stroke-width="2" fill="none"/>
        <path class="topo-flow-line" d="M410 42 L570 42" stroke="#10b981" stroke-width="2" fill="none"/>
        <path class="topo-flow-line" d="M410 128 L570 128" stroke="#38bdf8" stroke-width="2" fill="none"/>
        <path class="topo-flow-line" d="M410 42 L570 128" stroke="#818cf8" stroke-width="1.5" opacity="0.6" fill="none"/>
        <g transform="translate(20,57)"><rect width="105" height="56" rx="12" fill="url(#nodeBg)" stroke="#6366f1" stroke-width="1.5"/><text x="52" y="25" text-anchor="middle" fill="#e0e7ff" font-size="11" font-weight="800">Nginx Edge</text><text x="52" y="42" text-anchor="middle" fill="#94a3b8" font-size="9">gzip • Fail2Ban</text></g>
        <g transform="translate(270,14)"><rect width="140" height="56" rx="12" fill="url(#nodeBg)" stroke="#6366f1" stroke-width="1.5"/><circle cx="14" cy="14" r="3.5" fill="#10b981"/><text x="72" y="26" text-anchor="middle" fill="#fff" font-size="11" font-weight="800">rois-os :8082</text><text x="72" y="42" text-anchor="middle" fill="#a5b4fc" font-size="9">Owner + Command</text></g>
        <g transform="translate(270,100)"><rect width="140" height="56" rx="12" fill="#1c1509" stroke="#f59e0b" stroke-width="1.5"/><circle cx="14" cy="14" r="3.5" fill="#10b981"/><text x="72" y="26" text-anchor="middle" fill="#fde68a" font-size="11" font-weight="800">rok-db :8081</text><text x="72" y="42" text-anchor="middle" fill="#fbbf24" font-size="9">Tim RoK (Isolated)</text></g>
        <g transform="translate(570,14)"><rect width="160" height="56" rx="12" fill="#0c1d18" stroke="#10b981" stroke-width="1.5"/><circle cx="14" cy="14" r="3.5" fill="#10b981"/><text x="82" y="26" text-anchor="middle" fill="#d1fae5" font-size="11" font-weight="800">Hermes + 9Router</text><text x="82" y="42" text-anchor="middle" fill="#6ee7b7" font-size="9">AI Gateway • Telegram</text></g>
        <g transform="translate(570,100)"><rect width="160" height="56" rx="12" fill="#0d1824" stroke="#38bdf8" stroke-width="1.5"/><circle cx="14" cy="14" r="3.5" fill="#10b981"/><text x="82" y="26" text-anchor="middle" fill="#e0f2fe" font-size="11" font-weight="800">TiDB Cloud SG</text><text x="82" y="42" text-anchor="middle" fill="#7dd3fc" font-size="9">Daily .sql.gz OK</text></g>
    </svg>
</div>

@if(!empty($rokSummary))
<div id="cmdRokSnapshot" class="rois-card mb-4">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div>
            <h2 class="m-0 text-sm font-bold">Ringkasan Bisnis RoK Joki (Eco Snapshot)</h2>
            <p class="m-0 text-[11px] text-[var(--rois-text-muted)]">Sinkron live 30s dari database <code>rok-db</code></p>
        </div>
        <form method="POST" action="{{ route('sso.launch', 'rok-db') }}" class="m-0">@csrf<button type="submit" class="rois-btn rois-btn-sm">Buka RoK Joki →</button></form>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="rounded-xl border border-[var(--border)] bg-[var(--bg3)] p-3"><div class="text-[10px] uppercase tracking-wider text-[var(--text3)]">Kingdoms</div><div class="text-xl font-bold rois-num mt-0.5">{{ $rokSummary['kingdoms'] }}</div></div>
        <div class="rounded-xl border border-[var(--border)] bg-[var(--bg3)] p-3"><div class="text-[10px] uppercase tracking-wider text-[var(--text3)]">Akun Aman</div><div class="text-xl font-bold rois-num mt-0.5 text-nova-green">{{ $rokSummary['accounts_aman'] }}</div></div>
        <div class="rounded-xl border border-[var(--border)] bg-[var(--bg3)] p-3"><div class="text-[10px] uppercase tracking-wider text-[var(--text3)]">Karakter Aktif</div><div class="text-xl font-bold rois-num mt-0.5">{{ $rokSummary['chars_aktif'] }}</div></div>
        <div class="rounded-xl border border-[var(--border)] bg-[var(--bg3)] p-3"><div class="text-[10px] uppercase tracking-wider text-[var(--text3)]">Order Pending</div><div class="text-xl font-bold rois-num mt-0.5 {{ $rokSummary['pending_orders'] > 0 ? 'text-amber-400' : '' }}">{{ $rokSummary['pending_orders'] }}</div></div>
    </div>
</div>
@endif

{{-- Row 1: 4 KPI Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 mb-4">
    <div class="rois-card">
        <div class="text-xs text-[var(--rois-text-muted)] mb-1">Live CPU / RAM</div>
        <div class="flex items-baseline gap-2">
            <span id="kpiCpu" class="text-2xl font-bold rois-num">{{ number_format((float)($latestMetrics->cpu_pct ?? 0), 1) }}%</span>
            <span id="kpiRam" class="text-xs text-[var(--rois-text-muted)] rois-num">RAM {{ $latestMetrics ? round($latestMetrics->ram_used_mb / max(1, $latestMetrics->ram_total_mb) * 100, 1) : 0 }}%</span>
        </div>
        <div id="kpiLoad" class="text-[11px] text-[var(--rois-text-subtle)] mt-1 rois-num">Load: {{ $latestMetrics->load_1m ?? '0.00' }}</div>
    </div>

    <div class="rois-card">
        <div class="text-xs text-[var(--rois-text-muted)] mb-1">Security Threats (24h)</div>
        <div class="flex items-baseline gap-2">
            <span class="text-2xl font-bold rois-num">{{ $security24h['total'] }}</span>
            <span class="rois-badge {{ $security24h['critical'] > 0 ? 'rois-badge-danger' : 'rois-badge-ok' }} rois-num">{{ $security24h['critical'] }} crit</span>
        </div>
        <div class="text-[11px] text-[var(--rois-text-subtle)] mt-1 rois-num">Active Fail2Ban bans: {{ $activeBans }}</div>
    </div>

    <div class="rois-card">
        <div class="text-xs text-[var(--rois-text-muted)] mb-1">Ecosystem Health</div>
        <div class="flex items-baseline gap-2">
            <span class="text-2xl font-bold rois-num">{{ $servicesUp }}/{{ $services->count() }}</span>
            <span class="rois-badge {{ $servicesUp === $services->count() && $services->count() > 0 ? 'rois-badge-ok' : 'rois-badge-warn' }}">UP</span>
        </div>
        <div class="text-[11px] text-[var(--rois-text-subtle)] mt-1 rois-num">Disk: {{ $latestMetrics ? round($latestMetrics->disk_used_gb, 1).'/'.round($latestMetrics->disk_total_gb, 1).' GB' : '-' }}</div>
    </div>

    <div class="rois-card">
        <div class="text-xs text-[var(--rois-text-muted)] mb-1">9Router AI Guard</div>
        <div class="flex items-baseline gap-2">
            <span id="kpiAiActive" class="text-2xl font-bold rois-num">{{ $ai->active_keys ?? 0 }}</span>
            <span id="kpiAiCool" class="rois-badge rois-badge-info rois-num">{{ $ai->cooldown_keys ?? 0 }} cooldown</span>
        </div>
        <div id="kpiHermes" class="text-[11px] text-[var(--rois-text-subtle)] mt-1">Hermes: standby</div>
    </div>
</div>

{{-- Row 2: 7:5 Live Ring-Buffer Chart + Security/Auth Feed --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-4 mb-4">
    <div class="rois-card lg:col-span-7">
        <div class="flex items-center justify-between mb-3">
            <h2 class="m-0 text-sm font-bold">Live Telemetry (60-Point Ring Buffer)</h2>
            <span id="chartNet" class="text-[11px] text-[var(--rois-text-muted)] rois-num">RX 0 / TX 0 KB/s</span>
        </div>
        <div style="position:relative;height:240px;">
            <canvas id="roisLiveChart"></canvas>
        </div>
    </div>

    <div class="rois-card lg:col-span-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="m-0 text-sm font-bold">Security &amp; Auth Feed</h2>
            <a href="{{ route('command.security') }}" class="text-xs text-[var(--rois-accent-text)] no-underline">Lihat semua →</a>
        </div>
        <div class="flex flex-col gap-2 max-h-[240px] overflow-y-auto">
            @forelse($recentSecurity as $ev)
                <div class="flex items-center justify-between gap-2 p-2 rounded-lg" style="background:var(--rois-surface-2);border:1px solid var(--rois-border);">
                    <div class="min-w-0">
                        <div class="text-xs font-semibold truncate rois-num">{{ $ev->attacker_ip }} <span class="text-[var(--rois-text-subtle)] font-normal">({{ $ev->source }})</span></div>
                        <div class="text-[11px] text-[var(--rois-text-muted)] truncate">{{ $ev->action_taken }} · {{ $ev->hit_count }}x</div>
                    </div>
                    <span class="rois-badge {{ $ev->severity === 'critical' ? 'rois-badge-danger' : ($ev->severity === 'high' ? 'rois-badge-warn' : 'rois-badge-info') }}">{{ $ev->severity }}</span>
                </div>
            @empty
                <div class="text-xs text-[var(--rois-text-muted)] py-6 text-center">Belum ada ancaman terdeteksi.</div>
            @endforelse
            @foreach($recentAuth->take(3) as $au)
                <div class="flex items-center justify-between gap-2 p-2 rounded-lg" style="background:var(--rois-surface-2);border:1px solid var(--rois-border);">
                    <div class="min-w-0">
                        <div class="text-xs font-semibold truncate">{{ $au->app_name }} · {{ $au->event_type }}</div>
                        <div class="text-[11px] text-[var(--rois-text-muted)] truncate rois-num">{{ $au->user_email }} · {{ $au->ip_address }}</div>
                    </div>
                    <span class="rois-badge rois-badge-accent">auth</span>
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Row 3: Ecosystem Apps + 1-Click SSO --}}
<h2 class="m-0 mb-2.5 text-sm font-bold">Ecosystem Applications</h2>
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
    <div class="rois-card flex flex-col justify-between gap-3">
        <div>
            <div class="flex items-center justify-between"><span class="font-bold text-sm">rok-db</span><span class="rois-badge rois-badge-ok">VPS</span></div>
            <p class="text-xs text-[var(--rois-text-muted)] mt-1 mb-0">Stok RSS, FIFO order, pajak 19%, ternak farm &amp; bot WA Fonnte.</p>
        </div>
        <form method="POST" action="{{ route('sso.launch', 'rok-db') }}" class="m-0">
            @csrf
            <button type="submit" class="rois-btn rois-btn-primary rois-btn-sm w-full">1-Klik Admin SSO →</button>
        </form>
    </div>

    <div class="rois-card flex flex-col justify-between gap-3">
        <div>
            <div class="flex items-center justify-between"><span class="font-bold text-sm">email-aja</span><span class="rois-badge rois-badge-info">Vercel</span></div>
            <p class="text-xs text-[var(--rois-text-muted)] mt-1 mb-0">Outreach AI, auto company finder, SMTP pool &amp; chunked mailer.</p>
        </div>
        <form method="POST" action="{{ route('sso.launch', 'email-aja') }}" class="m-0">
            @csrf
            <button type="submit" class="rois-btn rois-btn-sm w-full">1-Klik SSO →</button>
        </form>
    </div>

    <div class="rois-card flex flex-col justify-between gap-3">
        <div>
            <div class="flex items-center justify-between"><span class="font-bold text-sm">Personal OS</span><span class="rois-badge rois-badge-accent">Local</span></div>
            <p class="text-xs text-[var(--rois-text-muted)] mt-1 mb-0">Tugas kuliah, absensi, cashflow, trading XAUUSD, cupang &amp; AI coach.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="rois-btn rois-btn-sm w-full">Buka Personal OS →</a>
    </div>

    <div class="rois-card flex flex-col justify-between gap-3">
        <div>
            <div class="flex items-center justify-between"><span class="font-bold text-sm">CalcPro</span><span class="rois-badge rois-badge-ok">Static</span></div>
            <p class="text-xs text-[var(--rois-text-muted)] mt-1 mb-0">Kalkulator cepat ringan tanpa backend.</p>
        </div>
        <a href="http://31.58.231.46/calc/" target="_blank" rel="noopener" class="rois-btn rois-btn-sm w-full">Buka CalcPro ↗</a>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function(){
    const MAX_PTS = 60;
    const initHist = @json($metricHistory);
    const labels = initHist.map(m => (m.recorded_at || '').slice(11, 19));
    const cpuData = initHist.map(m => Number(m.cpu_pct || 0));
    const ramData = initHist.map(m => Math.round((Number(m.ram_used_mb || 0) / Math.max(1, Number(m.ram_total_mb || 1))) * 1000) / 10);

    const ctx = document.getElementById('roisLiveChart');
    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels,
            datasets: [
                { label: 'CPU %', data: cpuData, borderColor: '#6366f1', backgroundColor: 'rgba(99,102,241,0.12)', fill: true, tension: 0.25, pointRadius: 0, borderWidth: 2 },
                { label: 'RAM %', data: ramData, borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.08)', fill: true, tension: 0.25, pointRadius: 0, borderWidth: 2 },
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            scales: { y: { min: 0, max: 100, grid: { color: (document.documentElement.dataset.theme==='light'?'rgba(0,0,0,0.08)':'rgba(255,255,255,0.06)') }, ticks: { color: (document.documentElement.dataset.theme==='light'?'#52525b':'#a1a1aa') } }, x: { grid: { display: false }, ticks: { maxTicksLimit: 8, color: (document.documentElement.dataset.theme==='light'?'#52525b':'#a1a1aa') } } },
            plugins: { legend: { labels: { color: (document.documentElement.dataset.theme==='light'?'#3f3f46':'#a1a1aa'), boxWidth: 10 } } } // isLightChart
        }
    });

    window.roisStream.subscribe((d) => {
        const cpu = Number(d.cpu?.total_pct ?? 0);
        const ram = Number(d.memory?.used_pct ?? 0);
        const tsLabel = new Date((d.ts || Date.now()/1000) * 1000).toTimeString().slice(0, 8);
        if (labels.length >= MAX_PTS) { labels.shift(); cpuData.shift(); ramData.shift(); }
        labels.push(tsLabel); cpuData.push(cpu); ramData.push(ram);
        chart.update('none');

        document.getElementById('kpiCpu').textContent = cpu.toFixed(1) + '%';
        document.getElementById('kpiRam').textContent = 'RAM ' + ram.toFixed(1) + '%';
        document.getElementById('kpiLoad').textContent = 'Load: ' + (d.cpu?.load?.[0] ?? '0.00');
        document.getElementById('chartNet').textContent = `RX ${d.network?.rx_kbps ?? 0} / TX ${d.network?.tx_kbps ?? 0} KB/s`;
        if (d.private_services) {
            document.getElementById('kpiHermes').textContent = 'Hermes: ' + (d.private_services.hermes || 'unknown');
            const g = d.private_services['9router_guard'] || {};
            document.getElementById('kpiAiActive').textContent = g.active_keys ?? 0;
            document.getElementById('kpiAiCool').textContent = (g.cooldown_keys ?? 0) + ' cooldown';
        }
    });
})();
</script>
@endpush
