<div class="space-y-6">
    @php
        $dailyMetric = $budgetUsage['daily'];
        $weeklyMetric = $budgetUsage['weekly'];
        $upcomingTasks = $tasks->where('status', 'pending')->take(5);
        $recentCashflows = $cashflows->take(5);
        $activeKingdom = $kingdomEvents->whereIn('status', ['open', 'in_progress'])->take(4);
        $highlightGoals = $goals->where('status', 'active')->take(4);
        $attendanceByCourse = collect($attendanceSummaries)->keyBy('course_name');
        $totalTasks = max(1, $tasks->count());
        $donePct = round(($tasks->where('status', 'done')->count() / $totalTasks) * 100);
        $scoreCircumference = 226.19; // 2 * pi * 36
        $scoreOffset = round($scoreCircumference * (1 - ($engagement['daily_score'] / 100)), 2);
        $scoreColor = $engagement['daily_score'] >= 80 ? 'var(--green)' : ($engagement['daily_score'] >= 50 ? 'var(--sky)' : 'var(--amber)');
    @endphp

    {{-- Calm Daily Momentum Hero + Consistency Streak + Focus Timer --}}
    <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        {{-- Greeting, Readiness Ring & 14-Day Streak --}}
        <div class="silk-reveal nv-card nv-hero-card flex flex-col justify-between gap-5 p-5 sm:p-6 lg:col-span-8">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0 flex-1 space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-nova-green/30 bg-nova-green/10 px-2.5 py-0.5 text-[11px] font-semibold text-nova-green">
                            <span class="h-1.5 w-1.5 rounded-full bg-nova-green"></span>
                            {{ $engagement['streak_days'] }} Hari Streak Aktif
                        </span>
                        @if ($nextPendingTask)
                            <span
                                id="heroLiveCountdownPill"
                                data-target-iso="{{ $nextPendingTask->deadline->copy()->timezone('Asia/Jakarta')->toIso8601String() }}"
                                class="inline-flex items-center gap-1.5 rounded-full border border-nova-border2 bg-nova-bg3 px-2.5 py-0.5 text-[11px] font-medium text-nova-text2"
                            >
                                <span>Agenda terdekat:</span>
                                <strong class="max-w-[140px] truncate text-nova-text sm:max-w-[200px]">{{ $nextPendingTask->title }}</strong>
                                <span id="heroLiveCountdownVal" class="font-mono font-semibold text-nova-sky2">--</span>
                            </span>
                        @endif
                    </div>

                    <div>
                        <h2 class="font-display text-xl font-extrabold text-nova-text sm:text-2xl">{{ $engagement['greeting'] }}</h2>
                        <p class="mt-0.5 text-xs text-nova-text2">{{ $engagement['daily_hint'] }}</p>
                    </div>

                    <p class="text-[12px] italic text-nova-text3">&ldquo;{{ $engagement['quote'] }}&rdquo;</p>
                </div>

                {{-- Readiness Score SVG Ring --}}
                <div class="flex shrink-0 items-center gap-3.5 self-start rounded-2xl border border-nova-border bg-nova-bg3/70 px-4 py-3 sm:self-center">
                    <div class="relative h-20 w-20">
                        <svg class="h-20 w-20 -rotate-90" viewBox="0 0 84 84" aria-hidden="true">
                            <circle cx="42" cy="42" r="36" fill="none" stroke="rgb(var(--nv-border))" stroke-width="6" />
                            <circle
                                id="dailyScoreRing"
                                cx="42"
                                cy="42"
                                r="36"
                                fill="none"
                                stroke="{{ $scoreColor }}"
                                stroke-width="6"
                                stroke-linecap="round"
                                stroke-dasharray="{{ $scoreCircumference }}"
                                stroke-dashoffset="{{ $scoreCircumference }}"
                                data-target-offset="{{ $scoreOffset }}"
                                style="transition: stroke-dashoffset 1.1s cubic-bezier(0.16, 1, 0.3, 1);"
                            />
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="font-display text-lg font-extrabold leading-none text-nova-text">{{ $engagement['daily_score'] }}%</span>
                            <span class="mt-0.5 text-[9px] uppercase tracking-wider text-nova-text3">Siap</span>
                        </div>
                    </div>
                    <div class="text-xs">
                        <p class="font-semibold text-nova-text">Skor Hari Ini</p>
                        <p class="mt-0.5 text-[11px] text-nova-text2">{{ $engagement['active_today_count'] }} catatan tercatat</p>
                        <a href="{{ route('dashboard', ['tab' => 'input']) }}" class="mt-1.5 inline-block text-[11px] font-semibold text-nova-sky2 hover:underline">
                            + Catat Progres &rarr;
                        </a>
                    </div>
                </div>
            </div>

            {{-- 14-Day Calm Consistency Heatmap --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-nova-border pt-3.5">
                <div class="flex items-center gap-2 text-[11px] text-nova-text2">
                    <span class="font-semibold text-nova-text">Konsistensi 14 Hari</span>
                    <span class="text-nova-text3">&bull;</span>
                    <span>Tugas, absen, cashflow, trading, &amp; habit</span>
                </div>
                <div class="flex items-center gap-1.5" aria-label="Aktivitas 14 hari terakhir">
                    @foreach ($engagement['heatmap_14d'] as $cell)
                        @php
                            $cellBg = match ($cell['level']) {
                                3 => 'bg-nova-green border-nova-green',
                                2 => 'bg-nova-green/60 border-nova-green/70',
                                1 => 'bg-nova-green/25 border-nova-green/40',
                                default => 'bg-nova-bg3 border-nova-border',
                            };
                        @endphp
                        <span
                            title="{{ $cell['date'] }}: {{ $cell['count'] }} aktivitas"
                            class="h-3.5 w-3.5 rounded-[4px] border transition duration-300 hover:scale-125 {{ $cellBg }}"
                        ></span>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Calm Interactive Focus Timer (Pomodoro Session) --}}
        <div class="silk-reveal nv-card flex flex-col justify-between p-5 lg:col-span-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-nova-text3">Mode Fokus</p>
                    <h3 id="focusModeLabel" class="font-display text-sm font-bold text-nova-text">Sesi Belajar / Kerja</h3>
                </div>
                <div class="inline-flex items-center gap-1 rounded-lg border border-nova-border bg-nova-bg3 p-0.5 text-[11px]">
                    <button type="button" onclick="setFocusPreset(25, 'Sesi Fokus (25m)')" class="focus-preset-btn rounded-md bg-nova-sky4 px-2 py-1 font-semibold text-nova-sky2" data-mins="25">25m</button>
                    <button type="button" onclick="setFocusPreset(50, 'Deep Work (50m)')" class="focus-preset-btn rounded-md px-2 py-1 font-medium text-nova-text2 hover:text-nova-text" data-mins="50">50m</button>
                    <button type="button" onclick="setFocusPreset(5, 'Istirahat (5m)')" class="focus-preset-btn rounded-md px-2 py-1 font-medium text-nova-text2 hover:text-nova-text" data-mins="5">5m</button>
                </div>
            </div>

            <div class="my-4 flex items-baseline justify-between">
                <span id="focusTimerDisplay" class="font-display text-4xl font-extrabold tracking-tight text-nova-text tabular-nums">25:00</span>
                <span id="focusTimerState" class="rounded-full border border-nova-border bg-nova-bg3 px-2.5 py-0.5 text-[11px] font-medium text-nova-text2">Siap</span>
            </div>

            <div>
                <div class="mb-3 h-1.5 w-full overflow-hidden rounded-full bg-nova-bg3">
                    <div id="focusTimerBar" class="h-full rounded-full bg-nova-sky transition-all duration-500" style="width: 100%"></div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="focusStartPauseBtn" onclick="toggleFocusTimer()" class="nv-btn-primary flex-1 py-2 text-xs">
                        Mulai Fokus
                    </button>
                    <button type="button" onclick="resetFocusTimer()" class="nv-btn-ghost px-3 py-2 text-xs">
                        Reset
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- Top 4 NovaPay KPI Cards --}}
    <section class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
        {{-- 1. Saldo Cashflow --}}
        <div class="silk-reveal stat-block">
            <div class="flex items-start justify-between">
                <div class="stat-icon">
                    <svg class="h-[18px] w-[18px] fill-none stroke-nova-sky" viewBox="0 0 24 24" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2L2 7l10 5 10-5-10-5z" />
                        <path d="M2 17l10 5 10-5" />
                        <path d="M2 12l10 5 10-5" />
                    </svg>
                </div>
                <a href="{{ route('dashboard', ['tab' => 'cashflows']) }}" class="rounded-full border border-nova-border bg-nova-bg3 px-2.5 py-0.5 text-[11px] font-medium text-nova-text2 transition hover:border-nova-sky hover:text-nova-sky2">
                    Diagram &rarr;
                </a>
            </div>

            <div class="mt-3">
                <p class="text-xs font-medium text-nova-text3">Saldo Cashflow</p>
                <p
                    class="font-display mt-1 text-2xl font-extrabold {{ $cashflowSummary['balance']['net'] >= 0 ? 'text-nova-green' : 'text-nova-red' }}"
                    data-countup="{{ $cashflowSummary['balance']['net'] }}"
                    data-prefix="Rp "
                    data-format="id"
                >
                    Rp {{ number_format($cashflowSummary['balance']['net'], 0, ',', '.') }}
                </p>
            </div>

            @php
                $dailyBarWidth = min(100, max(5, $dailyMetric['percentage']));
                $dailyBarColor = $dailyMetric['level'] === 'exceeded' ? 'var(--red)' : ($dailyMetric['level'] === 'warning' ? 'var(--amber)' : 'var(--green)');

                $cf7Income = $cashflowAnalytics['series']['7d']['income'] ?? [];
                $cf7Expense = $cashflowAnalytics['series']['7d']['expense'] ?? [];
                $cf7Net = [];
                foreach ($cf7Income as $idx => $inc) {
                    $cf7Net[] = (int) $inc - (int) ($cf7Expense[$idx] ?? 0);
                }
                if (count($cf7Net) < 2) {
                    $cf7Net = [0, 0];
                }
                $cfMin = min($cf7Net);
                $cfMax = max($cf7Net);
                $cfSpan = max(1, $cfMax - $cfMin);
                $sparkPts = [];
                $stepX = 180 / max(1, count($cf7Net) - 1);
                foreach ($cf7Net as $i => $val) {
                    $x = round($i * $stepX, 1);
                    $y = $cfMax === $cfMin ? 18 : round(32 - (($val - $cfMin) / $cfSpan) * 26, 1);
                    $sparkPts[] = "{$x},{$y}";
                }
                $sparkLine = implode(' ', $sparkPts);
                $sparkArea = "0,36 {$sparkLine} 180,36";
                $sparkColor = ($cashflowAnalytics['series']['7d']['net'] ?? 0) >= 0 ? 'var(--green)' : 'var(--red)';
            @endphp
            <div class="mt-2.5">
                <svg class="h-9 w-full overflow-visible" viewBox="0 0 180 36" preserveAspectRatio="none" aria-hidden="true">
                    <defs>
                        <linearGradient id="cfSparkGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="{{ $sparkColor }}" stop-opacity="0.28" />
                            <stop offset="100%" stop-color="{{ $sparkColor }}" stop-opacity="0" />
                        </linearGradient>
                    </defs>
                    <polygon points="{{ $sparkArea }}" fill="url(#cfSparkGrad)" />
                    <polyline points="{{ $sparkLine }}" fill="none" stroke="{{ $sparkColor }}" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </div>
            <div class="mt-1 h-1 w-full overflow-hidden rounded-full bg-nova-bg3">
                <div class="nv-bar-fill h-full rounded-full" style="width: 0%; background: {{ $dailyBarColor }}" data-bar-width="{{ $dailyBarWidth }}%"></div>
            </div>

            <div class="mt-2.5 space-y-1 text-[11px] text-nova-text2">
                <div class="flex justify-between">
                    <span>Minggu ini:</span>
                    <span class="text-nova-text">+{{ number_format($cashflowSummary['week']['income'], 0, ',', '.') }} / -{{ number_format($cashflowSummary['week']['expense'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Bulan ini:</span>
                    <span class="text-nova-text">+{{ number_format($cashflowSummary['month']['income'], 0, ',', '.') }} / -{{ number_format($cashflowSummary['month']['expense'], 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        {{-- 2. Trading Performance --}}
        <div class="silk-reveal stat-block">
            <div class="flex items-start justify-between">
                <div class="stat-icon" style="background: rgb(var(--nv-green) / 0.12); border-color: rgb(var(--nv-green) / 0.24)">
                    <svg class="h-[18px] w-[18px] fill-none stroke-nova-green" viewBox="0 0 24 24" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="22 7 13.5 15.5 8.5 10.5 2 17" />
                        <polyline points="16 7 22 7 22 13" />
                    </svg>
                </div>
                <span class="rounded-full border border-nova-green/30 bg-nova-green/10 px-2.5 py-0.5 text-[11px] font-semibold text-nova-green">
                    {{ $tradeSummary['month']['win_rate'] }}% WR
                </span>
            </div>

            <div class="mt-3">
                <p class="text-xs font-medium text-nova-text3">Trading XAUUSD (Bulan Ini)</p>
                <p class="font-display mt-1 text-2xl font-extrabold {{ $tradeSummary['month']['pnl'] >= 0 ? 'text-nova-green' : 'text-nova-red' }}">
                    {{ $tradeSummary['month']['pnl'] >= 0 ? '+' : '' }}{{ number_format($tradeSummary['month']['pnl'], 2, '.', ',') }}
                </p>
            </div>

            <div class="mt-3 h-1 w-full overflow-hidden rounded-full bg-nova-bg3">
                <div class="nv-bar-fill h-full rounded-full bg-nova-green" style="width: 0%" data-bar-width="{{ min(100, max(5, $tradeSummary['month']['win_rate'])) }}%"></div>
            </div>

            <div class="mt-2.5 space-y-1 text-[11px] text-nova-text2">
                <div class="flex justify-between">
                    <span>Minggu ini ({{ $tradeSummary['week']['total'] }}x):</span>
                    <span class="{{ $tradeSummary['week']['pnl'] >= 0 ? 'text-nova-green' : 'text-nova-red' }}">
                        {{ $tradeSummary['week']['pnl'] >= 0 ? '+' : '' }}{{ number_format($tradeSummary['week']['pnl'], 2, '.', ',') }} ({{ $tradeSummary['week']['win_rate'] }}% WR)
                    </span>
                </div>
                <div class="flex justify-between">
                    <span>Rekap bulan:</span>
                    <span class="text-nova-text">W:{{ $tradeSummary['month']['wins'] }} L:{{ $tradeSummary['month']['losses'] }} BE:{{ $tradeSummary['month']['bes'] }}</span>
                </div>
            </div>
        </div>

        {{-- 3. Tugas Pending --}}
        <div class="silk-reveal stat-block">
            <div class="flex items-start justify-between">
                <div class="stat-icon">
                    <svg class="h-[18px] w-[18px] fill-none stroke-nova-sky" viewBox="0 0 24 24" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 11l3 3L22 4" />
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                    </svg>
                </div>
                <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $todayStats['urgent_tasks'] > 0 ? 'border-nova-red/40 bg-nova-red/10 text-nova-red' : 'border-nova-green/30 bg-nova-green/10 text-nova-green' }}">
                    {{ $todayStats['urgent_tasks'] }} &le; H-3
                </span>
            </div>

            <div class="mt-3">
                <p class="text-xs font-medium text-nova-text3">Tugas Pending</p>
                <p class="font-display mt-1 text-2xl font-extrabold text-nova-text" data-countup="{{ $todayStats['pending_tasks'] }}">
                    {{ $todayStats['pending_tasks'] }}
                </p>
            </div>

            <div class="mt-3 h-1 w-full overflow-hidden rounded-full bg-nova-bg3">
                <div class="nv-bar-fill h-full rounded-full bg-nova-sky" style="width: 0%" data-bar-width="{{ $donePct }}%"></div>
            </div>

            <div class="mt-2.5 space-y-1 text-[11px] text-nova-text2">
                <div class="flex justify-between">
                    <span>Jatuh tempo &le; H-3:</span>
                    <span class="{{ $todayStats['urgent_tasks'] > 0 ? 'font-semibold text-nova-amber' : 'text-nova-green' }}">{{ $todayStats['urgent_tasks'] }} tugas</span>
                </div>
                <div class="flex justify-between">
                    <span>Progress selesai:</span>
                    <span class="text-nova-text">{{ $donePct }}% ({{ $tasks->count() }} total)</span>
                </div>
            </div>
        </div>

        {{-- 4. Agenda Hari Ini & Kingdom Jockey --}}
        <div class="silk-reveal stat-block">
            <div class="flex items-start justify-between">
                <div class="stat-icon" style="background: rgb(var(--nv-sky2) / 0.12); border-color: rgb(var(--nv-sky2) / 0.24)">
                    <svg class="h-[18px] w-[18px] fill-none stroke-nova-sky2" viewBox="0 0 24 24" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10" />
                        <polyline points="12 6 12 12 16 14" />
                    </svg>
                </div>
                <span class="rounded-full border border-nova-sky/30 bg-nova-sky/10 px-2.5 py-0.5 text-[11px] font-medium text-nova-sky2">
                    {{ $kingdomSummary['open_count'] }} KJ Aktif
                </span>
            </div>

            <div class="mt-3">
                <p class="text-xs font-medium text-nova-text3">Agenda Hari Ini</p>
                <p class="font-display mt-1 text-2xl font-extrabold text-nova-sky">
                    {{ $todayStats['classes_today'] }} Kuliah &bull; {{ $todayStats['betta_due_today'] }} Cupang
                </p>
            </div>

            <div class="mt-3 h-1 w-full overflow-hidden rounded-full bg-nova-bg3">
                <div class="nv-bar-fill h-full rounded-full bg-nova-sky2" style="width: 0%" data-bar-width="{{ min(100, max(15, ($todayStats['classes_today'] + $todayStats['betta_due_today']) * 20)) }}%"></div>
            </div>

            <div class="mt-2.5 space-y-1 text-[11px] text-nova-text2">
                <div class="flex justify-between">
                    <span>Workout / Game (7h):</span>
                    <span class="text-nova-text">{{ $lifestyleSummary['week']['workout_minutes'] }}m / {{ $lifestyleSummary['week']['gaming_minutes'] }}m</span>
                </div>
                <div class="flex justify-between">
                    <span>Omzet KJ (bln):</span>
                    <span class="text-nova-green">Rp {{ number_format($kingdomSummary['month_amount'], 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </section>

    {{-- View-Only Snapshot Grid --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        {{-- Left Column: Agenda & Tugas --}}
        <div class="space-y-4 lg:col-span-7">
            {{-- Jadwal Kuliah Hari Ini --}}
            <div class="nv-card p-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display text-base font-bold text-nova-text">Kuliah Hari Ini</h2>
                        <p class="text-xs text-nova-text2">{{ $todayStats['today_label'] }}</p>
                    </div>
                    <div class="flex items-center gap-3 text-xs font-medium">
                        <a href="{{ route('dashboard', ['tab' => 'calendar']) }}" class="text-nova-green hover:text-nova-text">
                            Kalender &amp; Share WA &rarr;
                        </a>
                        <a href="{{ route('dashboard', ['tab' => 'schedules']) }}" class="text-nova-sky2 hover:text-nova-text">
                            Jadwal &rarr;
                        </a>
                    </div>
                </div>

                <div class="mt-4 space-y-2.5">
                    @forelse ($todayClasses as $cls)
                        @php
                            $attSummary = $attendanceByCourse->get($cls->course_name);
                        @endphp
                        <div class="nv-subcard flex flex-wrap items-center justify-between gap-3 p-3.5">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-nova-sky2">
                                        {{ substr((string) $cls->start_time, 0, 5) }} - {{ substr((string) $cls->end_time, 0, 5) }}
                                    </span>
                                    @if ($cls->room_or_link)
                                        <span class="rounded-md border border-nova-border bg-nova-bg2 px-2 py-0.5 text-[11px] text-nova-text2">
                                            {{ $cls->room_or_link }}
                                        </span>
                                    @endif
                                </div>
                                <p class="font-display mt-1 truncate font-bold text-nova-text">{{ $cls->course_name }}</p>
                                @if ($attSummary)
                                    <p class="text-[11px] text-nova-text2">
                                        Absensi: {{ $attSummary['total_recorded'] }}/{{ $attSummary['target_meetings'] }} ({{ $attSummary['attendance_pct'] }}%)
                                    </p>
                                @endif
                            </div>

                            @if ($attSummary && $attSummary['attended_today'])
                                <span class="rounded-full border border-nova-green/30 bg-nova-green/10 px-3 py-1 text-xs font-medium text-nova-green">
                                    Sudah Absen
                                </span>
                            @else
                                <form method="POST" action="{{ route('dashboard.attendance.store') }}">
                                    @csrf
                                    <input type="hidden" name="redirect_tab" value="overview">
                                    <input type="hidden" name="class_schedule_id" value="{{ $cls->id }}">
                                    <input type="hidden" name="course_name" value="{{ $cls->course_name }}">
                                    <input type="hidden" name="status" value="hadir">
                                    <button type="submit" class="rounded-lg border border-nova-green/40 bg-nova-green/10 px-3 py-1.5 text-xs font-semibold text-nova-green transition hover:bg-nova-green/20">
                                        Tandai Hadir
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-nova-border py-6 text-center text-xs text-nova-text3">
                            Tidak ada jadwal kuliah aktif hari ini.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Tugas Pending Terdekat --}}
            <div class="nv-card p-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display text-base font-bold text-nova-text">Tugas Pending Terdekat</h2>
                        <p class="text-xs text-nova-text2">Menampilkan maksimal 5 deadline paling dekat</p>
                    </div>
                    <a href="{{ route('dashboard', ['tab' => 'tasks']) }}" class="text-xs font-medium text-nova-sky2 hover:text-nova-text">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <div class="mt-4 space-y-2.5">
                    @forelse ($upcomingTasks as $task)
                        <div class="nv-subcard flex flex-wrap items-center justify-between gap-3 p-3.5">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase {{ $task->source === 'kuliah' ? 'border-nova-sky/30 bg-nova-sky/10 text-nova-sky2' : 'border-nova-border2 bg-nova-bg2 text-nova-text2' }}">
                                        {{ $task->source }}
                                    </span>
                                    <span class="font-mono text-[11px] {{ $task->deadline->isPast() ? 'font-semibold text-nova-red' : 'text-nova-text2' }}">
                                        {{ $task->deadline->timezone('Asia/Jakarta')->format('d M H:i') }} WIB
                                    </span>
                                </div>
                                <p class="mt-1 truncate text-sm font-semibold text-nova-text">
                                    {{ $task->title }}
                                    @if ($task->link)
                                        <a href="{{ $task->link }}" target="_blank" rel="noopener" class="ml-1 text-xs font-normal text-nova-sky hover:underline">&nearr;</a>
                                    @endif
                                </p>
                            </div>

                            <form method="POST" action="{{ route('dashboard.tasks.toggle', $task) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="redirect_tab" value="overview">
                                <button type="submit" class="rounded-lg border border-nova-green/40 bg-nova-green/10 px-3 py-1.5 text-xs font-semibold text-nova-green transition hover:bg-nova-green/20">
                                    Selesai
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-nova-border py-6 text-center text-xs text-nova-text3">
                            Semua tugas sudah beres.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Transaksi Cashflow Terbaru --}}
            <div class="nv-card p-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display text-base font-bold text-nova-text">Arus Kas Terbaru</h2>
                        <p class="text-xs text-nova-text2">5 catatan pemasukan &amp; pengeluaran terakhir</p>
                    </div>
                    <a href="{{ route('dashboard', ['tab' => 'cashflows']) }}" class="text-xs font-medium text-nova-sky2 hover:text-nova-text">
                        Lihat Diagram &rarr;
                    </a>
                </div>

                <div class="mt-4 divide-y divide-nova-border/70">
                    @forelse ($recentCashflows as $cf)
                        <div class="flex items-center justify-between gap-3 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-nova-text">
                                    {{ $cf->category }}
                                    @if ($cf->notes)
                                        <span class="text-xs font-normal text-nova-text2">&bull; {{ $cf->notes }}</span>
                                    @endif
                                </p>
                                <p class="font-mono text-[11px] text-nova-text3">{{ $cf->logged_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
                            </div>
                            <span class="font-display shrink-0 text-sm font-bold {{ $cf->type === 'income' ? 'text-nova-green' : 'text-nova-red' }}">
                                {{ $cf->type === 'income' ? '+' : '-' }}Rp {{ number_format($cf->amount, 0, ',', '.') }}
                            </span>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-nova-text3">Belum ada transaksi cashflow.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right Column: Budget, Cupang, Kingdom Jockey, Goals --}}
        <div class="space-y-4 lg:col-span-5">
            {{-- Budget Control Ringkas --}}
            <div class="nv-card p-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-base font-bold text-nova-text">Budget Anti-Boros</h2>
                    <a href="{{ route('dashboard', ['tab' => 'cashflows']) }}" class="text-xs font-medium text-nova-sky2 hover:text-nova-text">Detail &rarr;</a>
                </div>

                <div class="mt-4 space-y-3.5">
                    @foreach ([$dailyMetric, $weeklyMetric, $budgetUsage['monthly']] as $metric)
                        @php
                            $mColor = match ($metric['level']) {
                                'exceeded' => 'var(--red)',
                                'warning' => 'var(--amber)',
                                default => 'var(--green)',
                            };
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-nova-text">Limit {{ $metric['label'] }}</span>
                                <span class="font-mono text-nova-text2">
                                    Rp {{ number_format($metric['spent'], 0, ',', '.') }} / {{ number_format($metric['limit'], 0, ',', '.') }}
                                    (<span style="color: {{ $mColor }}">{{ $metric['percentage'] }}%</span>)
                                </span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-nova-bg3">
                                <div class="nv-bar-fill h-full rounded-full" style="width: 0%; background: {{ $mColor }}" data-bar-width="{{ min(100, $metric['percentage']) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Cupang Hari Ini --}}
            <div class="nv-card p-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-base font-bold text-nova-text">Perawatan Cupang</h2>
                    <a href="{{ route('dashboard', ['tab' => 'betta']) }}" class="text-xs font-medium text-nova-sky2 hover:text-nova-text">Semua Tank &rarr;</a>
                </div>

                <div class="mt-4 space-y-2.5">
                    @forelse ($todayBetta as $betta)
                        <div class="nv-subcard flex items-center justify-between gap-2 p-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-nova-text">{{ $betta->tank_name }}</p>
                                <p class="text-xs text-nova-amber">{{ $betta->activityLabel() }} &bull; Jatuh tempo hari ini</p>
                            </div>
                            <form method="POST" action="{{ route('dashboard.betta.done', $betta) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="redirect_tab" value="overview">
                                <button type="submit" class="rounded-lg border border-nova-green/40 bg-nova-green/10 px-3 py-1.5 text-xs font-semibold text-nova-green transition hover:bg-nova-green/20">
                                    Sudah
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-nova-border py-5 text-center text-xs text-nova-text3">
                            Semua tank cupang aman / belum jatuh tempo hari ini.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Kingdom Jockey Aktif --}}
            <div class="nv-card p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-display text-base font-bold text-nova-text">Order Kingdom Jockey</h2>
                        <p class="text-xs text-nova-text2">Omzet minggu: Rp {{ number_format($kingdomSummary['week_amount'], 0, ',', '.') }}</p>
                    </div>
                    <a href="{{ route('dashboard', ['tab' => 'kingdom']) }}" class="text-xs font-medium text-nova-sky2 hover:text-nova-text">Buka KJ &rarr;</a>
                </div>

                <div class="mt-4 space-y-2.5">
                    @forelse ($activeKingdom as $order)
                        <div class="nv-subcard flex items-center justify-between gap-2 p-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-nova-text">{{ $order->title }}</p>
                                <p class="font-mono text-xs text-nova-green">Rp {{ number_format($order->amount, 0, ',', '.') }}</p>
                            </div>
                            <span class="rounded-full border px-2.5 py-0.5 text-[10px] font-semibold uppercase {{ $order->status === 'in_progress' ? 'border-nova-sky/30 bg-nova-sky/10 text-nova-sky2' : 'border-nova-amber/30 bg-nova-amber/10 text-nova-amber' }}">
                                {{ $order->status }}
                            </span>
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-nova-border py-5 text-center text-xs text-nova-text3">
                            Tidak ada order aktif saat ini.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Goals Highlight --}}
            <div class="nv-card p-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-base font-bold text-nova-text">Progres Goals</h2>
                    <a href="{{ route('dashboard', ['tab' => 'goals']) }}" class="text-xs font-medium text-nova-sky2 hover:text-nova-text">Goals &amp; AI &rarr;</a>
                </div>

                <div class="mt-4 space-y-3">
                    @forelse ($highlightGoals as $goal)
                        @php
                            $gPct = $goal->progressPercentage();
                            $gColor = $goal->category === 'finance' ? 'var(--green)' : 'var(--sky)';
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="truncate font-medium text-nova-text">{{ $goal->title }}</span>
                                <span class="font-display shrink-0 font-bold" style="color: {{ $gColor }}">{{ $gPct }}%</span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-nova-bg3">
                                <div class="nv-bar-fill h-full rounded-full" style="width: 0%; background: {{ $gColor }}" data-bar-width="{{ $gPct }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-xs text-nova-text3">Belum ada goal aktif.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function initOverviewEngagement() {
        // Animate daily score ring smoothly
        const ring = document.getElementById('dailyScoreRing');
        if (ring && ring.dataset.targetOffset) {
            requestAnimationFrame(() => {
                setTimeout(() => {
                    ring.style.strokeDashoffset = ring.dataset.targetOffset;
                }, 140);
            });
        }

        // Live countdown for closest pending task/appointment
        const cdPill = document.getElementById('heroLiveCountdownPill');
        const cdVal = document.getElementById('heroLiveCountdownVal');
        if (cdPill && cdVal && cdPill.dataset.targetIso) {
            const targetMs = Date.parse(cdPill.dataset.targetIso);
            function updateCountdown() {
                if (Number.isNaN(targetMs)) return;
                const diff = Math.max(0, Math.floor((targetMs - Date.now()) / 1000));
                if (diff === 0) {
                    cdVal.textContent = 'Sekarang!';
                    return;
                }
                const days = Math.floor(diff / 86400);
                const hrs = Math.floor((diff % 86400) / 3600);
                const mins = Math.floor((diff % 3600) / 60);
                const secs = diff % 60;

                if (days > 0) {
                    cdVal.textContent = `${days}h ${hrs}j`;
                } else if (hrs > 0) {
                    cdVal.textContent = `${hrs}j ${mins}m ${secs}d`;
                } else {
                    cdVal.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
                }
            }
            updateCountdown();
            setInterval(updateCountdown, 1000);
        }
    })();

    // Calm Persistent Focus Timer (Pomodoro)
    (function initFocusTimer() {
        const STORAGE_KEY = 'rois_focus_timer_v1';
        let state = {
            durationSec: 25 * 60,
            remainingSec: 25 * 60,
            endAtMs: null,
            running: false,
            label: 'Sesi Belajar / Kerja',
        };

        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && typeof parsed.durationSec === 'number') {
                    state = { ...state, ...parsed };
                    if (state.running && state.endAtMs) {
                        state.remainingSec = Math.max(0, Math.ceil((state.endAtMs - Date.now()) / 1000));
                        if (state.remainingSec === 0) {
                            state.running = false;
                            state.endAtMs = null;
                        }
                    }
                }
            }
        } catch (e) {}

        function saveState() {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
            } catch (e) {}
        }

        function playBell() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                [523.25, 659.25].forEach((freq, idx) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.value = freq;
                    gain.gain.setValueAtTime(0.08, ctx.currentTime + idx * 0.16);
                    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + idx * 0.16 + 0.45);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(ctx.currentTime + idx * 0.16);
                    osc.stop(ctx.currentTime + idx * 0.16 + 0.46);
                });
            } catch (e) {}
        }

        function render() {
            const disp = document.getElementById('focusTimerDisplay');
            const badge = document.getElementById('focusTimerState');
            const btn = document.getElementById('focusStartPauseBtn');
            const lbl = document.getElementById('focusModeLabel');
            const bar = document.getElementById('focusTimerBar');
            if (!disp || !btn) return;

            const mins = Math.floor(state.remainingSec / 60);
            const secs = state.remainingSec % 60;
            disp.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;

            if (lbl) lbl.textContent = state.label;
            if (badge) badge.textContent = state.running ? 'Berjalan' : (state.remainingSec === 0 ? 'Selesai!' : 'Siap');
            btn.textContent = state.running ? 'Jeda' : (state.remainingSec === 0 ? 'Ulangi' : 'Mulai Fokus');

            if (bar) {
                const pct = state.durationSec > 0 ? Math.round((state.remainingSec / state.durationSec) * 100) : 0;
                bar.style.width = `${pct}%`;
            }

            document.querySelectorAll('.focus-preset-btn').forEach((pBtn) => {
                const match = parseInt(pBtn.dataset.mins, 10) * 60 === state.durationSec;
                pBtn.className = `focus-preset-btn rounded-md px-2 py-1 transition ${match ? 'bg-nova-sky4 font-semibold text-nova-sky2' : 'font-medium text-nova-text2 hover:text-nova-text'}`;
            });
        }

        window.setFocusPreset = function (minutes, label) {
            state.durationSec = minutes * 60;
            state.remainingSec = minutes * 60;
            state.running = false;
            state.endAtMs = null;
            state.label = label;
            saveState();
            render();
        };

        window.toggleFocusTimer = function () {
            if (state.remainingSec <= 0) {
                state.remainingSec = state.durationSec;
            }

            if (state.running) {
                state.remainingSec = Math.max(0, Math.ceil((state.endAtMs - Date.now()) / 1000));
                state.running = false;
                state.endAtMs = null;
            } else {
                state.endAtMs = Date.now() + state.remainingSec * 1000;
                state.running = true;
            }
            saveState();
            render();
        };

        window.resetFocusTimer = function () {
            state.running = false;
            state.endAtMs = null;
            state.remainingSec = state.durationSec;
            saveState();
            render();
        };

        setInterval(() => {
            if (!state.running || !state.endAtMs) return;
            const left = Math.max(0, Math.ceil((state.endAtMs - Date.now()) / 1000));
            if (left !== state.remainingSec) {
                state.remainingSec = left;
                if (left === 0) {
                    state.running = false;
                    state.endAtMs = null;
                    playBell();
                    if (typeof window.spawnCompletionSparkle === 'function') {
                        window.spawnCompletionSparkle();
                    }
                }
                saveState();
                render();
            }
        }, 500);

        render();
    })();
</script>

