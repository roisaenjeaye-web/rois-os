@extends('layouts.command')
@section('title', 'Command Telemetry — rois-os')
@section('page_title', 'Telemetry Engine')

@section('cmd_primary_cta')
    <a href="{{ route('command.security') }}" class="rs-btn-primary px-4 py-2 text-xs">Security Radar</a>
@endsection

@push('head-scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endpush

@section('cmd_content')
@php
    $cpuInit = round((float)($latestMetrics->cpu_pct ?? 0), 1);
    $ramInit = $latestMetrics ? round($latestMetrics->ram_used_mb / max(1, $latestMetrics->ram_total_mb) * 100, 1) : 0;
    $diskUsed = $latestMetrics ? round($latestMetrics->disk_used_gb, 1) : 0;
    $diskTotal = $latestMetrics ? round($latestMetrics->disk_total_gb, 1) : 0;
    $diskPct = $diskTotal > 0 ? round(($diskUsed / $diskTotal) * 100) : 0;
    $topoCfg = [
        'rokKingdoms' => $rokSummary['kingdoms'] ?? 10,
        'aiKeys' => $ai->active_keys ?? 5,
        'activeBans' => $activeBans ?? 0,
    ];
@endphp

<div class="space-y-5">
    {{-- MODULE 00: CORNER-BRACKET QUICK COMMAND STRIP --}}
    <section class="rt-cmd-frame rs-enter rs-d1" aria-label="Quick Command Bar">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="rt-num-badge">00</span>
                <span class="rs-mono text-xs font-bold text-[var(--rs-ink)]">Perintah cepat ekosistem ROIS. Langsung eksekusi tanpa pindah menu.</span>
            </div>
            <span class="rt-live-tag">LIVE STREAM</span>
        </div>

        <form id="rtQuickCmdForm" data-strip-mode="command" class="rt-prompt-row">
            <div class="rt-prompt-input-wrap">
                <span class="rs-mono text-xs font-bold text-[var(--rs-signal)]">&gt;</span>
                <input id="rtQuickCmdInput" type="text" placeholder="Ketik tujuan: vps, security, ops, backup, calc, email, atau tekan Ctrl+K…" autocomplete="off" />
            </div>
            <button type="submit" class="rs-btn-primary shrink-0 px-4 py-2.5 text-xs">→ Jalankan</button>
        </form>

        <div class="rt-dollar-chips">
            <form method="POST" action="{{ route('sso.launch', 'rok-db') }}" class="m-0 inline-flex">@csrf
                <button type="submit" class="rt-dollar-chip"><span class="sym">$</span> sso open rok-db</button>
            </form>
            <a href="https://email-aja.vercel.app" target="_blank" rel="noopener" class="rt-dollar-chip"><span class="sym">$</span> open email-aja</a>
            <a href="http://31.58.231.46/calc/" target="_blank" rel="noopener" class="rt-dollar-chip"><span class="sym">$</span> open calcpro</a>
            <a href="{{ route('command.vps') }}" class="rt-dollar-chip"><span class="sym">$</span> inspect docker &amp; vps</a>
            <a href="{{ route('command.ops') }}" class="rt-dollar-chip"><span class="sym">$</span> check backups &amp; cron</a>
        </div>
    </section>

    {{-- MAIN EDITORIAL TELEMETRY ENGINE FRAME --}}
    <section class="rt-engine-shell space-y-4 rs-enter rs-d2">
        {{-- Engine Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3.5">
                <div class="rt-engine-banner">
                    <span class="text-[10px] font-bold tracking-wider uppercase opacity-95">ROIS COMMAND ENGINE</span>
                    <span class="text-[9.5px] opacity-80">4 LIVE TELEMETRY PANELS</span>
                </div>
                <div>
                    <h2 class="rt-heading m-0 text-lg font-extrabold text-[var(--rs-ink)] sm:text-xl">Setiap sinyal VPS, live.</h2>
                    <p class="m-0 text-xs text-[var(--rs-muted)]">Dipantau detik-per-detik langsung dari <code>rois-agent</code> SSE, Fail2Ban, dan 9Router Guard.</p>
                </div>
            </div>
            <div class="rs-mono inline-flex items-center gap-2 rounded-full border border-[var(--rs-border-strong)] bg-[var(--rs-surface-1)] px-3 py-1.5 text-[11px] font-semibold text-[var(--rs-ink)]">
                <span class="h-2 w-2 rounded-full bg-[var(--rs-ok)]"></span>
                <span>STREAM</span>
                <span class="opacity-35">·</span>
                <span data-wib-clock>--:--:-- WIB</span>
            </div>
        </div>

        {{-- 6-KPI TOP-ACCENTED METRIC STRIP --}}
        <div class="rt-kpi-grid">
            <a href="{{ route('command.vps') }}" class="rt-kpi-tile">
                <span class="rt-kpi-cap" style="background:#1d4ed8;"></span>
                <div class="rt-kpi-label">CPU LOAD</div>
                <div id="kpiCpu" class="rt-kpi-val">{{ number_format($cpuInit, 1) }}%</div>
                <div id="kpiLoad" class="rt-kpi-sub">load {{ $latestMetrics->load_1m ?? '0.00' }}</div>
            </a>

            <a href="{{ route('command.vps') }}" class="rt-kpi-tile">
                <span class="rt-kpi-cap" style="background:#059669;"></span>
                <div class="rt-kpi-label">MEMORY USED</div>
                <div id="kpiRam" class="rt-kpi-val">{{ number_format($ramInit, 1) }}%</div>
                <div class="rt-kpi-sub">{{ $latestMetrics ? round($latestMetrics->ram_used_mb) . '/' . round($latestMetrics->ram_total_mb) . ' MB' : 'live sse' }}</div>
            </a>

            <a href="{{ route('command.ops') }}" class="rt-kpi-tile">
                <span class="rt-kpi-cap" style="background:#0284c7;"></span>
                <div class="rt-kpi-label">STORAGE VPS</div>
                <div class="rt-kpi-val">{{ $diskPct }}%</div>
                <div class="rt-kpi-sub">{{ $diskUsed }} / {{ $diskTotal }} GB</div>
            </a>

            <a href="{{ route('command.ops') }}" class="rt-kpi-tile">
                <span class="rt-kpi-cap" style="background:#10b981;"></span>
                <div class="rt-kpi-label">SERVICES UP</div>
                <div class="rt-kpi-val">{{ $servicesUp }}/{{ $services->count() }}</div>
                <div class="rt-kpi-sub">health monitor aktif</div>
            </a>

            <a href="{{ route('command.security') }}" class="rt-kpi-tile">
                <span class="rt-kpi-cap" style="background:#e11d48;"></span>
                <div class="rt-kpi-label">SECURITY 24J</div>
                <div class="rt-kpi-val">{{ $security24h['total'] }}</div>
                <div class="rt-kpi-sub">{{ $security24h['critical'] }} crit · {{ $activeBans }} banned</div>
            </a>

            <a href="{{ route('command.vps') }}" class="rt-kpi-tile">
                <span class="rt-kpi-cap" style="background:#d97706;"></span>
                <div class="rt-kpi-label">9ROUTER KEYS</div>
                <div id="kpiAiActive" class="rt-kpi-val">{{ $ai->active_keys ?? 0 }}</div>
                <div id="kpiHermes" class="rt-kpi-sub"><span id="kpiAiCool">{{ $ai->cooldown_keys ?? 0 }} cd</span> · hermes standby</div>
            </a>
        </div>

        {{-- ROW 1: PANEL 01 (LIVE NODE GRAPH) + PANEL 02 ($ tail -f STREAM) --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            {{-- 01 LIVE ECOSYSTEM NODE GRAPH --}}
            <div class="rt-panel lg:col-span-7">
                <div class="rt-panel-head">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="rt-num-badge is-soft">01</span>
                        <span class="rs-mono text-[11px] font-bold text-[var(--rs-ink)]">LIVE TOPOLOGY</span>
                        <span class="hidden truncate text-[11px] text-[var(--rs-muted)] sm:inline">hub-and-spoke ekosistem · klik node untuk buka</span>
                    </div>
                    <span class="rt-live-tag">LIVE</span>
                </div>
                <div class="rt-topo-stage">
                    <canvas id="roisNodeTopology" data-topo-config='@json($topoCfg)' aria-label="Grafik node ekosistem ROIS live"></canvas>
                    <div class="rt-topo-legend" aria-hidden="true">
                        <div class="rt-topo-legend-row"><span><i class="rt-topo-dot" style="background:#1d4ed8;"></i>rok-db/</span><strong>{{ $rokSummary['kingdoms'] ?? 10 }} KD</strong></div>
                        <div class="rt-topo-legend-row"><span><i class="rt-topo-dot" style="background:#059669;"></i>9router/</span><strong>{{ $ai->active_keys ?? 0 }} keys</strong></div>
                        <div class="rt-topo-legend-row"><span><i class="rt-topo-dot" style="background:#0284c7;"></i>email-aja/</span><strong>Vercel</strong></div>
                        <div class="rt-topo-legend-row"><span><i class="rt-topo-dot" style="background:#d97706;"></i>security/</span><strong>{{ $activeBans }} ban</strong></div>
                    </div>
                    <div id="rtTopoStats" class="rt-topo-footer">zoom 100% · nodes 42 · links 41 · live</div>
                </div>
            </div>

            {{-- 02 LIVE $ tail -f TERMINAL LOG STREAM --}}
            <div class="rt-panel lg:col-span-5">
                <div class="rt-panel-head">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="rt-num-badge is-soft">02</span>
                        <span class="rs-mono text-[11px] font-bold text-[var(--rs-ink)]">EVENT LOG</span>
                        <span class="hidden truncate text-[11px] text-[var(--rs-muted)] sm:inline">auth, radar &amp; sse stream</span>
                    </div>
                    <a href="{{ route('command.security') }}" class="rs-mono text-[10.5px] font-semibold text-[var(--rs-signal)] no-underline hover:underline">Radar →</a>
                </div>
                <div id="roisTailLog" class="rt-terminal" role="log" aria-live="polite">
                    <div class="rt-term-cmd">$ tail -f /var/log/rois-telemetry.log</div>
                    @foreach($recentSecurity->take(6) as $ev)
                        @php
                            $scCls = $ev->severity === 'critical' ? 'is-err' : ($ev->severity === 'high' ? 'is-warn' : 'is-info');
                            $evTime = !empty($ev->detected_at) ? \Illuminate\Support\Carbon::parse($ev->detected_at)->timezone('Asia/Jakarta')->format('H:i:s') : '--:--:--';
                        @endphp
                        <div class="rt-log-line">
                            <span class="rt-log-ts">{{ $evTime }}</span>
                            <span class="rt-log-code {{ $scCls }}">{{ strtoupper(substr((string)($ev->severity ?? 'INFO'), 0, 4)) }}</span>
                            <span class="rt-log-msg">{{ $ev->attacker_ip }} · {{ $ev->source }} · {{ $ev->action_taken }}</span>
                            <span class="rt-log-lat">{{ $ev->hit_count }}x</span>
                        </div>
                    @endforeach
                    @foreach($recentAuth->take(5) as $au)
                        @php
                            $auCls = str_contains((string)$au->event_type, 'fail') || str_contains((string)$au->event_type, 'lock') ? 'is-err' : 'is-ok';
                            $auTime = !empty($au->created_at) ? \Illuminate\Support\Carbon::parse($au->created_at)->timezone('Asia/Jakarta')->format('H:i:s') : '--:--:--';
                        @endphp
                        <div class="rt-log-line">
                            <span class="rt-log-ts">{{ $auTime }}</span>
                            <span class="rt-log-code {{ $auCls }}">{{ $auCls === 'is-err' ? '401' : '200' }}</span>
                            <span class="rt-log-msg">{{ $au->app_name }} · {{ $au->event_type }} · {{ $au->user_email }}</span>
                            <span class="rt-log-lat">{{ $au->ip_address }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ROW 2: PANEL 03 (ANALOG SPEEDOMETER GAUGES) + PANEL 04 (60-TICK LIVE TIMELINE) --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            {{-- 03 PRECISION RADIAL GAUGES --}}
            <div class="rt-panel lg:col-span-5">
                <div class="rt-panel-head">
                    <div class="flex items-center gap-2">
                        <span class="rt-num-badge is-soft">03</span>
                        <span class="rs-mono text-[11px] font-bold text-[var(--rs-ink)]">HARDWARE GAUGES</span>
                    </div>
                    <span class="rt-live-tag">ACTIVE</span>
                </div>
                <div class="rt-gauge-wrap">
                    <canvas id="roisCpuGauge" class="rt-gauge-canvas" data-init="{{ $cpuInit }}" aria-label="Meteran CPU Live"></canvas>
                    <canvas id="roisRamGauge" class="rt-gauge-canvas" data-init="{{ $ramInit }}" aria-label="Meteran RAM Live"></canvas>
                </div>
                <div class="grid grid-cols-3 divide-x divide-[var(--rs-border)] border-t border-[var(--rs-border)] bg-[var(--rs-surface-2)]/50 px-3 py-2.5 text-center">
                    <div>
                        <div class="rs-mono text-[9.5px] uppercase text-[var(--rs-subtle)]">LOAD AVG</div>
                        <div id="rtGaugeLoad" class="rs-mono mt-0.5 text-[11px] font-bold text-[var(--rs-ink)]">{{ $latestMetrics->load_1m ?? '0.00' }}</div>
                    </div>
                    <div>
                        <div class="rs-mono text-[9.5px] uppercase text-[var(--rs-subtle)]">SWAP</div>
                        <div id="rtGaugeSwap" class="rs-mono mt-0.5 text-[11px] font-bold text-[var(--rs-ink)]">0 MB</div>
                    </div>
                    <div>
                        <div class="rs-mono text-[9.5px] uppercase text-[var(--rs-subtle)]">NET RX/TX</div>
                        <div id="rtGaugeNet" class="rs-mono mt-0.5 text-[11px] font-bold text-[var(--rs-signal)]">0k / 0k</div>
                    </div>
                </div>
            </div>

            {{-- 04 LIVE 60-TICK TELEMETRY CHART --}}
            <div class="rt-panel lg:col-span-7">
                <div class="rt-panel-head">
                    <div class="flex items-center gap-2">
                        <span class="rt-num-badge is-soft">04</span>
                        <span class="rs-mono text-[11px] font-bold text-[var(--rs-ink)]">LIVE TIMELINE (60 TICKS)</span>
                    </div>
                    <span id="chartNet" class="rs-mono text-[10.5px] text-[var(--rs-muted)]">RX 0 / TX 0 KB/s</span>
                </div>
                <div class="p-4">
                    <div style="position:relative;height:185px;">
                        <canvas id="roisLiveChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- BUSINESS ECOSYSTEM SNAPSHOT (RoK Joki + 1-Click SSO) --}}
    @if(!empty($rokSummary))
    <section id="cmdRokSnapshot" class="rs-card rs-enter rs-d3 p-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="rt-num-badge is-soft">05</span>
                <div>
                    <h2 class="m-0 text-sm font-bold text-[var(--rs-ink)]">Sinkronisasi Bisnis RoK Joki</h2>
                    <p class="m-0 text-xs text-[var(--rs-muted)]">Data operasional real-time dari <code>rok-db</code></p>
                </div>
            </div>
            <form method="POST" action="{{ route('sso.launch', 'rok-db') }}" class="m-0">@csrf
                <button type="submit" data-loading-label="Membuka…" class="rs-btn-primary px-4 py-1.5 text-xs">Buka RoK Joki (SSO) →</button>
            </form>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-3.5"><div class="rs-mono text-[10px] uppercase text-[var(--rs-muted)]">Kingdoms</div><div class="rt-heading mt-1 text-2xl font-extrabold">{{ $rokSummary['kingdoms'] }}</div></div>
            <div class="rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-3.5"><div class="rs-mono text-[10px] uppercase text-[var(--rs-muted)]">Akun Aman</div><div class="rt-heading mt-1 text-2xl font-extrabold text-[var(--rs-ok)]">{{ $rokSummary['accounts_aman'] }}</div></div>
            <div class="rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-3.5"><div class="rs-mono text-[10px] uppercase text-[var(--rs-muted)]">Karakter Aktif</div><div class="rt-heading mt-1 text-2xl font-extrabold">{{ $rokSummary['chars_aktif'] }}</div></div>
            <div class="rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-3.5"><div class="rs-mono text-[10px] uppercase text-[var(--rs-muted)]">Order Pending</div><div class="rt-heading mt-1 text-2xl font-extrabold {{ $rokSummary['pending_orders'] > 0 ? 'text-[var(--rs-warn)]' : '' }}">{{ $rokSummary['pending_orders'] }}</div></div>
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
            cpu: dark ? '#60a5fa' : '#1d4ed8',
            cpuBg: dark ? 'rgba(96,165,250,0.14)' : 'rgba(29,78,216,0.10)',
            ram: dark ? '#34d399' : '#059669',
            ramBg: dark ? 'rgba(52,211,153,0.10)' : 'rgba(5,150,105,0.08)',
            grid: dark ? 'rgba(148,163,184,0.10)' : 'rgba(15,23,42,0.07)',
            tick: dark ? '#94a3b8' : '#475569'
        };
    }

    const tc = themeCfg();
    const chart = new Chart(document.getElementById('roisLiveChart'), {
        type: 'line',
        data: {
            labels,
            datasets: [
                { label: 'CPU %', data: cpuData, borderColor: tc.cpu, backgroundColor: tc.cpuBg, fill: true, tension: 0.25, pointRadius: 0, borderWidth: 2 },
                { label: 'RAM %', data: ramData, borderColor: tc.ram, backgroundColor: tc.ramBg, fill: true, tension: 0.25, pointRadius: 0, borderWidth: 2 }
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

        const elCpu = document.getElementById('kpiCpu'); if (elCpu) elCpu.textContent = cpu.toFixed(1) + '%';
        const elRam = document.getElementById('kpiRam'); if (elRam) elRam.textContent = ram.toFixed(1) + '%';
        const elLoad = document.getElementById('kpiLoad'); if (elLoad) elLoad.textContent = 'load ' + (d.cpu?.load?.[0] ?? '0.00');
        const elNet = document.getElementById('chartNet'); if (elNet) elNet.textContent = `RX ${d.network?.rx_kbps ?? 0} / TX ${d.network?.tx_kbps ?? 0} KB/s`;
        if (d.private_services) {
            const g = d.private_services['9router_guard'] || {};
            const elAi = document.getElementById('kpiAiActive'); if (elAi) elAi.textContent = String(g.active_keys ?? 0);
            const elH = document.getElementById('kpiHermes'); if (elH) elH.innerHTML = `<span id="kpiAiCool">${g.cooldown_keys ?? 0} cd</span> · hermes ${d.private_services.hermes || 'standby'}`;
        }
    });
})();
</script>
@endpush
