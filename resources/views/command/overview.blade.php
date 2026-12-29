@extends('layouts.command')
@section('title', 'Command Overview — rois-os')
@section('page_title', 'Overview')

@section('cmd_primary_cta')
    <a href="{{ route('command.security') }}" class="rs-btn-primary px-3.5 py-2 text-xs">Security Radar</a>
@endsection

@push('head-scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endpush

@section('cmd_content')
<div class="space-y-5">
    {{-- Live 3D Interactive Infrastructure Constellation (Synced to SSE CPU/RAM) --}}
    <section id="vpsTopologyMap" class="rs-card rs-spotlight rs-enter rs-d1 p-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="m-0 text-sm font-bold text-[var(--rs-ink)]">Live 3D Infrastructure Constellation</h2>
                <p class="m-0 mt-0.5 text-xs text-[var(--rs-muted)]">Topologi 3 zona terisolasi dengan kecepatan aliran paket real-time.</p>
            </div>
            <span class="rs-pill rs-pill-ok rs-mono">● 5 Nodes Online</span>
        </div>

        <div class="rs-canvas-stage rs-cinema-sheen relative overflow-hidden">
            <div class="relative h-[210px] w-full sm:h-[245px]">
                <img src="/media/studio-command.jpg" alt="" aria-hidden="true" class="rs-media-bg opacity-30 dark:opacity-35">
                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[var(--rs-surface-1)]/85 via-transparent to-[var(--rs-surface-1)]/45"></div>
                <canvas data-rois-3d="infra-constellation" class="relative z-10" aria-label="Visualisasi 3D topologi infrastruktur VPS interaktif"></canvas>
            </div>
            <div data-topo-hud class="border-t border-[var(--rs-border)] bg-[var(--rs-surface-2)]/70 px-3.5 py-2 truncate rs-mono text-[11px] text-[var(--rs-muted)]">
                5 node aktif · arahkan kursor atau klik node untuk membuka modul terkait
            </div>
        </div>
    </section>

    {{-- Executive KPI Ribbon --}}
    <section class="rs-card rs-enter rs-d2 grid grid-cols-1 divide-y divide-[var(--rs-border)] sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
        <a href="{{ route('command.vps') }}" class="block p-5 no-underline transition hover:bg-[var(--rs-surface-2)]/60">
            <div class="text-xs text-[var(--rs-muted)]">Live CPU / RAM</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span id="kpiCpu" class="rs-mono text-2xl font-bold text-[var(--rs-ink)]">{{ number_format((float)($latestMetrics->cpu_pct ?? 0), 1) }}%</span>
                <span id="kpiRam" class="rs-mono text-xs text-[var(--rs-muted)]">RAM {{ $latestMetrics ? round($latestMetrics->ram_used_mb / max(1, $latestMetrics->ram_total_mb) * 100, 1) : 0 }}%</span>
            </div>
            <div id="kpiLoad" class="rs-mono mt-1.5 text-[11px] text-[var(--rs-subtle)]">Load {{ $latestMetrics->load_1m ?? '0.00' }}</div>
        </a>

        <a href="{{ route('command.security') }}" class="block p-5 no-underline transition hover:bg-[var(--rs-surface-2)]/60">
            <div class="flex items-center justify-between text-xs text-[var(--rs-muted)]">
                <span>Ancaman (24j)</span>
                <span class="rs-pill {{ $security24h['critical'] > 0 ? 'rs-pill-danger' : 'rs-pill-ok' }} rs-mono">{{ $security24h['critical'] }} crit</span>
            </div>
            <div class="rs-mono mt-2 text-2xl font-bold text-[var(--rs-ink)]">{{ $security24h['total'] }}</div>
            <div class="rs-mono mt-1.5 text-[11px] text-[var(--rs-subtle)]">Fail2Ban aktif: {{ $activeBans }}</div>
        </a>

        <a href="{{ route('command.ops') }}" class="block p-5 no-underline transition hover:bg-[var(--rs-surface-2)]/60">
            <div class="flex items-center justify-between text-xs text-[var(--rs-muted)]">
                <span>Kesehatan Layanan</span>
                <span class="rs-pill {{ $servicesUp === $services->count() && $services->count() > 0 ? 'rs-pill-ok' : 'rs-pill-warn' }}">UP</span>
            </div>
            <div class="rs-mono mt-2 text-2xl font-bold text-[var(--rs-ink)]">{{ $servicesUp }}/{{ $services->count() }}</div>
            <div class="rs-mono mt-1.5 text-[11px] text-[var(--rs-subtle)]">Disk {{ $latestMetrics ? round($latestMetrics->disk_used_gb, 1).'/'.round($latestMetrics->disk_total_gb, 1).' GB' : '-' }}</div>
        </a>

        <div class="p-5">
            <div class="flex items-center justify-between text-xs text-[var(--rs-muted)]">
                <span>9Router AI Guard</span>
                <span id="kpiAiCool" class="rs-pill rs-pill-signal rs-mono">{{ $ai->cooldown_keys ?? 0 }} cd</span>
            </div>
            <div id="kpiAiActive" class="rs-mono mt-2 text-2xl font-bold text-[var(--rs-ink)]">{{ $ai->active_keys ?? 0 }} <span class="text-xs font-normal text-[var(--rs-muted)]">keys</span></div>
            <div id="kpiHermes" class="rs-mono mt-1.5 text-[11px] text-[var(--rs-subtle)]">Hermes: standby</div>
        </div>
    </section>

    {{-- Live Telemetry Chart + Security/Auth Feed --}}
    <div class="rs-enter rs-d3 grid grid-cols-1 gap-5 lg:grid-cols-12">
        <section class="rs-card p-5 lg:col-span-7">
            <div class="mb-3 flex items-center justify-between gap-2">
                <h2 class="m-0 text-sm font-bold text-[var(--rs-ink)]">Telemetri Live (60 Titik)</h2>
                <span id="chartNet" class="rs-mono text-[11px] text-[var(--rs-muted)]">RX 0 / TX 0 KB/s</span>
            </div>
            <div style="position:relative;height:240px;">
                <canvas id="roisLiveChart"></canvas>
            </div>
        </section>

        <section class="rs-card p-5 lg:col-span-5">
            <div class="mb-3 flex items-center justify-between">
                <div class="flex items-center gap-2"><span class="rs-radar-dot" aria-hidden="true"></span><h2 class="m-0 text-sm font-bold text-[var(--rs-ink)]">Radar Keamanan &amp; Auth</h2></div>
                <a href="{{ route('command.security') }}" class="text-xs font-medium text-[var(--rs-muted)] no-underline hover:text-[var(--rs-ink)]">Detail →</a>
            </div>
            <div class="flex max-h-[240px] flex-col gap-2 overflow-y-auto pr-1">
                @forelse($recentSecurity as $ev)
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] px-3 py-2.5">
                        <div class="min-w-0">
                            <div class="rs-mono truncate text-xs font-semibold text-[var(--rs-ink)]">{{ $ev->attacker_ip }} <span class="font-normal text-[var(--rs-subtle)]">({{ $ev->source }})</span></div>
                            <div class="truncate text-[11px] text-[var(--rs-muted)]">{{ $ev->action_taken }} · {{ $ev->hit_count }}x</div>
                        </div>
                        <span class="rs-pill {{ $ev->severity === 'critical' ? 'rs-pill-danger' : ($ev->severity === 'high' ? 'rs-pill-warn' : 'rs-pill-signal') }}">{{ $ev->severity }}</span>
                    </div>
                @empty
                    <div class="rs-empty py-6">
                        <p class="text-xs font-medium text-[var(--rs-ink)]">Belum ada ancaman terdeteksi</p>
                    </div>
                @endforelse
                @foreach($recentAuth->take(3) as $au)
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] px-3 py-2.5">
                        <div class="min-w-0">
                            <div class="truncate text-xs font-semibold text-[var(--rs-ink)]">{{ $au->app_name }} · {{ $au->event_type }}</div>
                            <div class="rs-mono truncate text-[11px] text-[var(--rs-muted)]">{{ $au->user_email }} · {{ $au->ip_address }}</div>
                        </div>
                        <span class="rs-pill">auth</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- Optional RoK Business Eco Snapshot --}}
    @if(!empty($rokSummary))
    <section id="cmdRokSnapshot" class="rs-card rs-enter rs-d4 p-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="m-0 text-sm font-bold text-[var(--rs-ink)]">Ringkasan Bisnis RoK Joki</h2>
                <p class="m-0 text-xs text-[var(--rs-muted)]">Sinkronisasi live dari database <code>rok-db</code></p>
            </div>
            <form method="POST" action="{{ route('sso.launch', 'rok-db') }}" class="m-0">@csrf
                <button type="submit" data-loading-label="Membuka…" class="rs-btn-ghost px-3 py-1.5 text-xs">Buka RoK Joki (SSO) →</button>
            </form>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-3.5"><div class="text-[11px] text-[var(--rs-muted)]">Kingdoms</div><div class="rs-mono mt-1 text-xl font-bold">{{ $rokSummary['kingdoms'] }}</div></div>
            <div class="rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-3.5"><div class="text-[11px] text-[var(--rs-muted)]">Akun Aman</div><div class="rs-mono mt-1 text-xl font-bold text-[var(--rs-ok)]">{{ $rokSummary['accounts_aman'] }}</div></div>
            <div class="rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-3.5"><div class="text-[11px] text-[var(--rs-muted)]">Karakter Aktif</div><div class="rs-mono mt-1 text-xl font-bold">{{ $rokSummary['chars_aktif'] }}</div></div>
            <div class="rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-3.5"><div class="text-[11px] text-[var(--rs-muted)]">Order Pending</div><div class="rs-mono mt-1 text-xl font-bold {{ $rokSummary['pending_orders'] > 0 ? 'text-[var(--rs-warn)]' : '' }}">{{ $rokSummary['pending_orders'] }}</div></div>
        </div>
    </section>
    @endif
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

    function themeCfg() {
        const dark = document.documentElement.classList.contains('dark');
        return {
            cpu: dark ? '#5899ff' : '#2364d2',
            cpuBg: dark ? 'rgba(88,153,255,0.11)' : 'rgba(35,100,210,0.09)',
            ram: dark ? '#34c38f' : '#15845a',
            ramBg: dark ? 'rgba(52,195,143,0.07)' : 'rgba(21,132,90,0.07)',
            grid: dark ? 'rgba(255,255,255,0.06)' : 'rgba(15,20,30,0.07)',
            tick: dark ? '#8a93a2' : '#5a6372'
        };
    }

    const tc = themeCfg();
    const chart = new Chart(document.getElementById('roisLiveChart'), {
        type: 'line',
        data: {
            labels,
            datasets: [
                { label: 'CPU %', data: cpuData, borderColor: tc.cpu, backgroundColor: tc.cpuBg, fill: true, tension: 0.25, pointRadius: 0, borderWidth: 1.8 },
                { label: 'RAM %', data: ramData, borderColor: tc.ram, backgroundColor: tc.ramBg, fill: true, tension: 0.25, pointRadius: 0, borderWidth: 1.8 }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false, animation: false,
            scales: {
                y: { min: 0, max: 100, grid: { color: tc.grid }, ticks: { color: tc.tick, font: { family: 'JetBrains Mono', size: 10 } } },
                x: { grid: { display: false }, ticks: { maxTicksLimit: 7, color: tc.tick, font: { family: 'JetBrains Mono', size: 10 } } }
            },
            plugins: { legend: { labels: { color: tc.tick, boxWidth: 10, font: { family: 'Plus Jakarta Sans', size: 11 } } } }
        }
    });

    window.addEventListener('rois:theme-changed', () => {
        const c = themeCfg();
        chart.data.datasets[0].borderColor = c.cpu; chart.data.datasets[0].backgroundColor = c.cpuBg;
        chart.data.datasets[1].borderColor = c.ram; chart.data.datasets[1].backgroundColor = c.ramBg;
        chart.options.scales.y.grid.color = c.grid; chart.options.scales.y.ticks.color = c.tick;
        chart.options.scales.x.ticks.color = c.tick; chart.options.plugins.legend.labels.color = c.tick;
        chart.update('none');
    });

    window.roisStream.subscribe((d) => {
        const cpu = Number(d.cpu?.total_pct ?? 0), ram = Number(d.memory?.used_pct ?? 0);
        const tsLabel = new Date((d.ts || Date.now()/1000) * 1000).toTimeString().slice(0, 8);
        if (labels.length >= MAX_PTS) { labels.shift(); cpuData.shift(); ramData.shift(); }
        labels.push(tsLabel); cpuData.push(cpu); ramData.push(ram);
        chart.update('none');

        document.getElementById('kpiCpu').textContent = cpu.toFixed(1) + '%';
        document.getElementById('kpiRam').textContent = 'RAM ' + ram.toFixed(1) + '%';
        document.getElementById('kpiLoad').textContent = 'Load ' + (d.cpu?.load?.[0] ?? '0.00');
        document.getElementById('chartNet').textContent = `RX ${d.network?.rx_kbps ?? 0} / TX ${d.network?.tx_kbps ?? 0} KB/s`;
        if (d.private_services) {
            document.getElementById('kpiHermes').textContent = 'Hermes: ' + (d.private_services.hermes || 'unknown');
            const g = d.private_services['9router_guard'] || {};
            document.getElementById('kpiAiActive').innerHTML = `${g.active_keys ?? 0} <span class="text-xs font-normal text-[var(--rs-muted)]">keys</span>`;
            document.getElementById('kpiAiCool').textContent = (g.cooldown_keys ?? 0) + ' cd';
        }
    });
})();
</script>
@endpush
