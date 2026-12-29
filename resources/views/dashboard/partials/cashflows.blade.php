<div class="space-y-6">
{{-- Interactive 3D Holographic Wealth Card --}}
    @php
        $cfBal = (float) ($cashflowSummary['balance']['net'] ?? 0);
        $cf30 = $cashflowAnalytics['series']['30d'] ?? ($cashflowSummary['month'] ?? []);
        $cfIn = (float) ($cf30['total_income'] ?? $cf30['income'] ?? 0);
        $cfOut = (float) ($cf30['total_expense'] ?? $cf30['expense'] ?? 0);
        $cfShield = ($budgetUsage['daily']['level'] ?? 'safe');
    @endphp
    <div class="workout-3d-stage">
        <div id="holoWealthCard" onmousemove="roisTiltCard(event,this)" onmouseleave="this.style.transform=''" class="holo-card-3d rounded-2xl border border-indigo-400/30 bg-gradient-to-br from-[#161731] via-[#111827] to-[#0b2321] p-5 shadow-xl">
            <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-widest text-indigo-300">
                        <span>◈ ROIS Wealth Vault</span>
                        <span class="rounded-full border px-2 py-0.5 text-[10px] {{ $cfShield === 'exceeded' ? 'border-red-400/40 bg-red-500/15 text-red-300' : 'border-emerald-400/40 bg-emerald-500/15 text-emerald-300' }}">
                            {{ $cfShield === 'exceeded' ? 'Over Limit' : 'Shield Aman' }}
                        </span>
                    </div>
                    <p class="font-display mt-2 text-3xl font-extrabold tracking-tight text-white">Rp {{ number_format($cfBal, 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-slate-300/80">30H Masuk: <strong class="text-emerald-300">+Rp {{ number_format($cfIn, 0, ',', '.') }}</strong> &bull; Keluar: <strong class="text-rose-300">-Rp {{ number_format($cfOut, 0, ',', '.') }}</strong></p>
                </div>
                <div class="hidden sm:flex h-14 w-20 items-center justify-center rounded-xl border border-white/15 bg-white/5 font-mono text-xs font-bold tracking-widest text-indigo-200 backdrop-blur">
                    3D • LIVE
                </div>
            </div>
        </div>
    </div>
    <script>
    window.roisTiltCard = window.roisTiltCard || function(e, el) {
        const r = el.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width - 0.5;
        const y = (e.clientY - r.top) / r.height - 0.5;
        el.style.transform = `perspective(900px) rotateY(${x * 10}deg) rotateX(${-y * 8}deg)`;
    };
    </script>

    @php
        $cfStats = $cashflowAnalytics['stats'];
        $cfSeries = $cashflowAnalytics['series'];
        $cfCategories = $cashflowAnalytics['top_categories'];
        $budgetPeriods = [
            'daily' => $budgetUsage['daily'],
            'weekly' => $budgetUsage['weekly'],
            'monthly' => $budgetUsage['monthly'],
        ];
        $budgetSettings = $budgetUsage['settings'];
    @endphp

    {{-- Cashflow Diagram & Analytics Stats (NovaPay Preview Layout) --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        {{-- Interactive Cashflow Chart --}}
        <div class="nv-subcard p-4 sm:p-5 lg:col-span-8">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-nova-green">
                            <span class="pulse-dot h-1.5 w-1.5 rounded-full bg-nova-green"></span>
                            Cashflow Diagram
                        </span>
                        <span id="cfChartPeriodLabel" class="rounded-full border border-nova-border bg-nova-bg2 px-2 py-0.5 text-[10px] text-nova-text2">
                            7 Hari Terakhir
                        </span>
                    </div>
                    <p id="cfChartNetVal" class="font-display mt-1.5 text-2xl font-extrabold {{ $cfSeries['7d']['net'] >= 0 ? 'text-nova-green' : 'text-nova-red' }}">
                        {{ $cfSeries['7d']['net'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($cfSeries['7d']['net']), 0, ',', '.') }}
                    </p>
                    <p id="cfChartSubVal" class="mt-0.5 text-xs text-nova-text2">
                        Masuk Rp {{ number_format($cfSeries['7d']['total_income'], 0, ',', '.') }} &bull; Keluar Rp {{ number_format($cfSeries['7d']['total_expense'], 0, ',', '.') }}
                    </p>
                </div>

                <div class="inline-flex items-center gap-1 rounded-xl border border-nova-border bg-nova-bg2 p-1 self-start">
                    <button type="button" data-cf-period="7d" onclick="switchCashflowPeriod('7d')"
                            class="cf-period-btn rounded-lg bg-nova-sky4 px-3 py-1.5 text-xs font-semibold text-nova-sky2 transition">
                        7H
                    </button>
                    <button type="button" data-cf-period="30d" onclick="switchCashflowPeriod('30d')"
                            class="cf-period-btn rounded-lg px-3 py-1.5 text-xs font-semibold text-nova-text2 transition hover:text-nova-text">
                        30H
                    </button>
                    <button type="button" data-cf-period="6m" onclick="switchCashflowPeriod('6m')"
                            class="cf-period-btn rounded-lg px-3 py-1.5 text-xs font-semibold text-nova-text2 transition hover:text-nova-text">
                        6B
                    </button>
                </div>
            </div>

            <div class="mt-4 h-64 w-full sm:h-72">
                <canvas id="cashflowDiagramCanvas"></canvas>
            </div>
        </div>

        {{-- Right Side Stats & Top Expense Categories --}}
        <div class="flex flex-col gap-3.5 lg:col-span-4">
            <div class="grid grid-cols-2 gap-3">
                <div class="nv-subcard p-3.5">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-nova-text3">Saving Rate (Bln)</p>
                    <p class="font-display mt-1 text-xl font-extrabold {{ $cfStats['saving_rate'] >= 20 ? 'text-nova-green' : ($cfStats['saving_rate'] >= 0 ? 'text-nova-sky' : 'text-nova-red') }}">
                        {{ $cfStats['saving_rate'] }}%
                    </p>
                    <p class="mt-0.5 text-[11px] text-nova-text2">{{ $cfStats['tx_count_month'] }} transaksi</p>
                </div>

                <div class="nv-subcard p-3.5">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-nova-text3">Rata-rata / Hari</p>
                    <p class="font-display mt-1 text-xl font-extrabold text-nova-text">
                        Rp {{ number_format($cfStats['avg_daily_expense'], 0, ',', '.') }}
                    </p>
                    <p class="mt-0.5 text-[11px] text-nova-text2">Pengeluaran harian</p>
                </div>
            </div>

            <div class="nv-subcard p-4">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-nova-text3">Pengeluaran Terbesar Bulan Ini</p>
                @if ($cfStats['largest_expense'])
                    <div class="mt-1.5 flex items-baseline justify-between gap-2">
                        <span class="font-display text-lg font-extrabold text-nova-red">
                            Rp {{ number_format($cfStats['largest_expense']['amount'], 0, ',', '.') }}
                        </span>
                        <span class="rounded-full border border-nova-border bg-nova-bg2 px-2.5 py-0.5 text-[11px] text-nova-text2">
                            {{ $cfStats['largest_expense']['category'] }}
                        </span>
                    </div>
                    @if (! empty($cfStats['largest_expense']['notes']))
                        <p class="mt-1 truncate text-xs text-nova-text2">{{ $cfStats['largest_expense']['notes'] }}</p>
                    @endif
                @else
                    <p class="mt-1.5 text-xs text-nova-text3">Belum ada pengeluaran bulan ini.</p>
                @endif
            </div>

            <div class="nv-subcard flex-1 p-4">
                <div class="flex items-center justify-between">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-nova-text3">Alokasi Pengeluaran (Bulan Ini)</p>
                    <span class="text-[11px] text-nova-text2">Top 5</span>
                </div>

                <div class="mt-3 space-y-3">
                    @forelse ($cfCategories as $cat)
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="flex items-center gap-2 font-medium text-nova-text">
                                    <span class="h-2 w-2 rounded-full" style="background: {{ $cat['color'] }}"></span>
                                    {{ $cat['category'] }}
                                </span>
                                <span class="font-mono text-nova-text2">
                                    Rp {{ number_format($cat['amount'], 0, ',', '.') }} ({{ $cat['percentage'] }}%)
                                </span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-nova-bg">
                                <div class="nv-bar-fill h-full rounded-full" style="width: 0%; background: {{ $cat['color'] }}" data-bar-width="{{ min(100, $cat['percentage']) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-xs text-nova-text3">Belum ada kategori pengeluaran bulan ini.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Budget Control & Anti-Boros --}}
    <div class="nv-subcard space-y-5 p-4 sm:p-5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-display text-base font-bold text-nova-text">Budget Control &amp; Anti-Boros</h2>
                <p class="text-xs text-nova-text2">
                    Batas pengeluaran besar mendadak:
                    <span class="font-semibold text-nova-amber">Rp {{ number_format($budgetSettings->big_expense_threshold, 0, ',', '.') }}</span> / transaksi
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'budget']) }}" class="nv-btn-ghost px-3 py-1.5 text-xs font-medium">
                    Ubah Limit Budget
                </a>
                <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'cashflows']) }}" class="nv-btn-primary px-3 py-1.5 text-xs">
                    + Catat Transaksi
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            @foreach ($budgetPeriods as $period)
                @php
                    $barColor = match ($period['level']) {
                        'exceeded' => 'var(--red)',
                        'warning' => 'var(--amber)',
                        default => 'var(--green)',
                    };
                    $textColor = match ($period['level']) {
                        'exceeded' => 'text-nova-red',
                        'warning' => 'text-nova-amber',
                        default => 'text-nova-green',
                    };
                    $width = min(100, max(0, $period['percentage']));
                @endphp
                <div class="rounded-xl border border-nova-border bg-nova-bg2 p-4 transition duration-300 hover:border-nova-border2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-nova-text">Limit {{ $period['label'] }}</span>
                        <span class="font-display font-bold {{ $textColor }}">{{ $period['percentage'] }}%</span>
                    </div>

                    <div class="mt-2.5 h-2.5 w-full overflow-hidden rounded-full bg-nova-bg">
                        <div class="nv-bar-fill h-full rounded-full" style="width: 0%; background: {{ $barColor }}" data-bar-width="{{ $width }}%"></div>
                    </div>

                    <div class="mt-2.5 flex items-center justify-between text-xs text-nova-text2">
                        <span>Rp {{ number_format($period['spent'], 0, ',', '.') }} / Rp {{ number_format($period['limit'], 0, ',', '.') }}</span>
                        @if ($period['over_by'] > 0)
                            <span class="font-semibold text-nova-red">Over Rp {{ number_format($period['over_by'], 0, ',', '.') }}</span>
                        @else
                            <span class="text-nova-text">Sisa Rp {{ number_format($period['remaining'], 0, ',', '.') }}</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-nova-border text-[11px] uppercase tracking-wider text-nova-text3">
                <tr>
                    <th class="py-3 pr-4">Waktu (WIB)</th>
                    <th class="py-3 pr-4">Tipe</th>
                    <th class="py-3 pr-4">Kategori</th>
                    <th class="py-3 pr-4">Nominal</th>
                    <th class="py-3 pr-4">Catatan</th>
                    <th class="py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-nova-border/70">
                @forelse ($cashflows as $cashflow)
                    <tr class="transition duration-300 hover:bg-nova-bg3/60">
                        <td class="py-3 pr-4 font-mono text-xs text-nova-text2">
                            {{ $cashflow->logged_at->timezone('Asia/Jakarta')->format('Y-m-d H:i') }}
                        </td>
                        <td class="py-3 pr-4">
                            <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $cashflow->type === 'income' ? 'border-nova-green/30 bg-nova-green/10 text-nova-green' : 'border-nova-red/30 bg-nova-red/10 text-nova-red' }}">
                                {{ $cashflow->type }}
                            </span>
                        </td>
                        <td class="py-3 pr-4 font-medium text-nova-text">{{ $cashflow->category }}</td>
                        <td class="py-3 pr-4 font-display font-bold {{ $cashflow->type === 'income' ? 'text-nova-green' : 'text-nova-red' }}">
                            {{ $cashflow->type === 'income' ? '+' : '-' }}Rp {{ number_format($cashflow->amount, 0, ',', '.') }}
                        </td>
                        <td class="py-3 pr-4 text-nova-text2">{{ $cashflow->notes ?: '-' }}</td>
                        <td class="py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" onclick="toggleRow('edit-cashflow-{{ $cashflow->id }}')" title="Edit Transaksi"
                                        class="nv-btn-ghost inline-flex h-8 w-8 items-center justify-center">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                                    </svg>
                                </button>
                                <form method="POST" action="{{ route('dashboard.cashflows.destroy', $cashflow) }}" data-confirm="Hapus transaksi {{ $cashflow->category }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Hapus Transaksi"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-nova-red/30 bg-nova-red/10 text-nova-red transition hover:bg-nova-red/20">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6" />
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <tr id="edit-cashflow-{{ $cashflow->id }}" class="hidden bg-nova-bg/90">
                        <td colspan="6" class="p-3">
                            <form method="POST" action="{{ route('dashboard.cashflows.update', $cashflow) }}" class="grid grid-cols-1 gap-2 md:grid-cols-12">
                                @csrf
                                @method('PUT')
                                <select name="type" class="nv-input md:col-span-2 px-2.5 py-2 text-xs">
                                    <option value="expense" @selected($cashflow->type === 'expense')>expense</option>
                                    <option value="income" @selected($cashflow->type === 'income')>income</option>
                                </select>
                                <input type="number" name="amount" min="1" value="{{ $cashflow->amount }}" required class="nv-input md:col-span-2 px-2.5 py-2 text-xs">
                                <input type="text" name="category" value="{{ $cashflow->category }}" required class="nv-input md:col-span-2 px-2.5 py-2 text-xs">
                                <input type="text" name="notes" value="{{ $cashflow->notes }}" placeholder="Catatan..." class="nv-input md:col-span-3 px-2.5 py-2 text-xs">
                                <input type="datetime-local" name="logged_at" value="{{ $cashflow->logged_at->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') }}" required class="nv-input md:col-span-2 px-2.5 py-2 text-xs">
                                <button type="submit" class="rounded-lg bg-nova-green px-3 py-2 text-xs font-semibold text-nova-accent md:col-span-1">
                                    Simpan
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-10 text-center text-nova-text3">Belum ada data cashflow.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    const cashflowSeriesData = @json($cfSeries);
    const cashflowPeriodNames = {
        '7d': '7 Hari Terakhir',
        '30d': '30 Hari Terakhir',
        '6m': '6 Bulan Terakhir',
    };
    let cashflowChartInstance = null;
    let currentCashflowPeriod = '7d';

    function formatIdr(value) {
        return 'Rp ' + Math.round(value).toLocaleString('id-ID');
    }

    function getChartPalette() {
        const css = getComputedStyle(document.documentElement);
        const readVar = (name, fallback) => (css.getPropertyValue(name) || '').trim() || fallback;
        const greenRgb = readVar('--nv-green', '70 193 142').split(/\s+/).join(', ');
        const redRgb = readVar('--nv-red', '223 106 106').split(/\s+/).join(', ');
        const borderRgb = readVar('--nv-border', '35 46 64').split(/\s+/).join(', ');

        return {
            green: readVar('--green', '#46C18E'),
            greenFill: `rgba(${greenRgb}, 0.72)`,
            red: readVar('--red', '#DF6A6A'),
            redFill: `rgba(${redRgb}, 0.72)`,
            bg2: readVar('--bg2', '#151B26'),
            border2: readVar('--border2', '#314057'),
            grid: `rgba(${borderRgb}, 0.55)`,
            text: readVar('--text', '#E6EDF5'),
            text2: readVar('--text2', '#93A6BD'),
            text3: readVar('--text3', '#63758C'),
        };
    }

    function renderCashflowChart(periodKey) {
        const canvas = document.getElementById('cashflowDiagramCanvas');
        if (!canvas || typeof Chart === 'undefined') return;

        currentCashflowPeriod = periodKey || '7d';
        const dataset = cashflowSeriesData[currentCashflowPeriod] || cashflowSeriesData['7d'];
        const p = getChartPalette();

        if (cashflowChartInstance) {
            cashflowChartInstance.destroy();
        }

        cashflowChartInstance = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: dataset.labels,
                datasets: [
                    {
                        label: 'Pemasukan',
                        data: dataset.income,
                        backgroundColor: p.greenFill,
                        borderColor: p.green,
                        borderWidth: 1.5,
                        borderRadius: 6,
                        maxBarThickness: 22,
                    },
                    {
                        label: 'Pengeluaran',
                        data: dataset.expense,
                        backgroundColor: p.redFill,
                        borderColor: p.red,
                        borderWidth: 1.5,
                        borderRadius: 6,
                        maxBarThickness: 22,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        labels: {
                            color: p.text2,
                            boxWidth: 10,
                            usePointStyle: true,
                            font: { family: 'Plus Jakarta Sans', size: 12 }
                        }
                    },
                    tooltip: {
                        backgroundColor: p.bg2,
                        borderColor: p.border2,
                        borderWidth: 1,
                        titleColor: p.text,
                        bodyColor: p.text2,
                        padding: 10,
                        callbacks: {
                            label: (ctx) => `${ctx.dataset.label}: ${formatIdr(ctx.parsed.y)}`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: p.grid, drawBorder: false },
                        ticks: { color: p.text2, font: { family: 'Plus Jakarta Sans', size: 11 }, maxRotation: 0 }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: p.grid, drawBorder: false },
                        ticks: {
                            color: p.text3,
                            font: { family: 'Plus Jakarta Sans', size: 11 },
                            callback: (val) => val >= 1000000 ? (val / 1000000).toFixed(1) + 'jt' : (val >= 1000 ? (val / 1000) + 'rb' : val)
                        }
                    }
                }
            }
        });
    }

    function switchCashflowPeriod(periodKey) {
        const dataset = cashflowSeriesData[periodKey];
        if (!dataset) return;

        document.querySelectorAll('.cf-period-btn').forEach((btn) => {
            const active = btn.dataset.cfPeriod === periodKey;
            btn.classList.toggle('bg-nova-sky4', active);
            btn.classList.toggle('text-nova-sky2', active);
            btn.classList.toggle('text-nova-text2', !active);
        });

        const netEl = document.getElementById('cfChartNetVal');
        const subEl = document.getElementById('cfChartSubVal');
        const lblEl = document.getElementById('cfChartPeriodLabel');

        if (netEl) {
            const sign = dataset.net >= 0 ? '+' : '-';
            netEl.textContent = `${sign}${formatIdr(Math.abs(dataset.net))}`;
            netEl.className = `font-display mt-1.5 text-2xl font-extrabold ${dataset.net >= 0 ? 'text-nova-green' : 'text-nova-red'}`;
        }
        if (subEl) {
            subEl.textContent = `Masuk ${formatIdr(dataset.total_income)} • Keluar ${formatIdr(dataset.total_expense)}`;
        }
        if (lblEl) {
            lblEl.textContent = cashflowPeriodNames[periodKey] || periodKey;
        }

        renderCashflowChart(periodKey);
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderCashflowChart('7d');
    });

    window.addEventListener('rois:theme-changed', () => {
        renderCashflowChart(currentCashflowPeriod);
    });
</script>
