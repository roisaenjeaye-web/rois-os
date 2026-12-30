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
        $scoreCircumference = 201.06;
        $scoreOffset = round($scoreCircumference * (1 - ($engagement['daily_score'] / 100)), 2);
        $scoreColor = $engagement['daily_score'] >= 80 ? 'var(--rs-ok)' : ($engagement['daily_score'] >= 50 ? 'var(--rs-signal)' : 'var(--rs-warn)');
    @endphp

    {{-- MODULE 00: CORNER-BRACKET PERSONAL QUICK CAPTURE BAR --}}
    <section class="rt-cmd-frame rs-enter rs-d1" aria-label="Quick Command Personal OS">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="rt-num-badge">00</span>
                <span class="rs-mono text-xs font-bold text-[var(--rs-ink)]">Catat tugas, pengeluaran, atau lompat ke modul dalam 1 detik.</span>
            </div>
            <span class="rt-live-tag"><span data-wib-clock>LIVE WIB</span></span>
        </div>

        <form id="rtQuickCmdForm" data-strip-mode="personal" class="rt-prompt-row">
            <div class="rt-prompt-input-wrap">
                <span class="rs-mono text-xs font-bold text-[var(--rs-signal)]">&gt;</span>
                <input id="rtQuickCmdInput" type="text" placeholder="Tulis tugas baru lalu Enter — atau ketik: cupang, trading, kas, server…" autocomplete="off" />
            </div>
            <button type="submit" class="rs-btn-primary shrink-0 px-4 py-2.5 text-xs">→ Catat</button>
        </form>

        <div class="rt-dollar-chips">
            <button type="button" onclick="window.openQuickCapture && openQuickCapture('task')" class="rt-dollar-chip"><span class="sym">$</span> + tugas baru</button>
            <button type="button" onclick="window.openQuickCapture && openQuickCapture('cashflow')" class="rt-dollar-chip"><span class="sym">$</span> + catat kas</button>
            <a href="{{ route('dashboard', ['tab' => 'betta']) }}" class="rt-dollar-chip"><span class="sym">$</span> buka akuarium cupang</a>
            <a href="{{ route('dashboard', ['tab' => 'trades']) }}" class="rt-dollar-chip"><span class="sym">$</span> jurnal xau/usd</a>
            <a href="{{ route('command.overview') }}" class="rt-dollar-chip"><span class="sym">$</span> live server telemetry</a>
        </div>
    </section>

    {{-- Row 1: Editorial Studio Hero + Living 3D Focus Orb & Pomodoro --}}
    <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="rs-card rs-spotlight rs-cinema-sheen rs-enter rs-d1 relative flex flex-col justify-between gap-6 overflow-hidden p-6 lg:col-span-7">
            <img src="/media/studio-personal.jpg" alt="" aria-hidden="true" class="rs-media-bg opacity-55 dark:opacity-60">
            <div class="rs-media-scrim"></div>
            <div class="relative z-10 flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0 flex-1 space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rs-pill rs-pill-ok rs-mono">{{ $engagement['streak_days'] }}h streak</span>
                        @if ($nextPendingTask)
                            <span id="heroLiveCountdownPill"
                                  data-target-iso="{{ $nextPendingTask->deadline->copy()->timezone('Asia/Jakarta')->toIso8601String() }}"
                                  class="rs-pill max-w-full">
                                <span class="truncate max-w-[140px]">{{ $nextPendingTask->title }}</span>
                                <span id="heroLiveCountdownVal" class="rs-mono font-semibold text-[var(--rs-signal)]">--</span>
                            </span>
                        @endif
                    </div>
                    <h2 class="text-2xl font-bold tracking-tight text-[var(--rs-ink)] sm:text-[26px]">{{ $engagement['greeting'] }}</h2>
                    <p class="max-w-xl text-sm leading-relaxed text-[var(--rs-muted)]">{{ $engagement['daily_hint'] }}</p>
                </div>

                <div class="flex shrink-0 items-center gap-3 self-start rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] px-3.5 py-2.5">
                    <div class="relative h-16 w-16">
                        <svg class="h-16 w-16 -rotate-90" viewBox="0 0 76 76" aria-hidden="true">
                            <circle cx="38" cy="38" r="32" fill="none" stroke="var(--rs-border-strong)" stroke-width="5" />
                            <circle id="dailyScoreRing" cx="38" cy="38" r="32" fill="none" stroke="{{ $scoreColor }}" stroke-width="5" stroke-linecap="round"
                                    stroke-dasharray="{{ $scoreCircumference }}" stroke-dashoffset="{{ $scoreCircumference }}" data-target-offset="{{ $scoreOffset }}"
                                    style="transition: stroke-dashoffset 950ms cubic-bezier(0.16, 1, 0.3, 1);" />
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="rs-mono text-sm font-bold text-[var(--rs-ink)]">{{ $engagement['daily_score'] }}%</span>
                        </div>
                    </div>
                    <div class="text-xs">
                        <p class="font-semibold text-[var(--rs-ink)]">Kesiapan</p>
                        <p class="text-[11px] text-[var(--rs-muted)]">{{ $engagement['active_today_count'] }} aktivitas</p>
                    </div>
                </div>
            </div>

            <div class="relative z-10 flex flex-wrap items-center justify-between gap-3 border-t border-[var(--rs-border)] pt-4">
                <span class="text-xs text-[var(--rs-muted)]">Konsistensi 14 hari terakhir</span>
                <div class="flex items-center gap-1.5" aria-label="Aktivitas 14 hari terakhir">
                    @foreach ($engagement['heatmap_14d'] as $cell)
                        @php
                            $cStyle = match ($cell['level']) {
                                3 => 'background:var(--rs-ok);border-color:var(--rs-ok);',
                                2 => 'background:rgba(52,195,143,0.55);border-color:rgba(52,195,143,0.65);',
                                1 => 'background:rgba(52,195,143,0.22);border-color:rgba(52,195,143,0.35);',
                                default => 'background:var(--rs-surface-2);border-color:var(--rs-border);',
                            };
                        @endphp
                        <span title="{{ $cell['date'] }}: {{ $cell['count'] }} aktivitas" style="{{ $cStyle }}"
                              class="h-3.5 w-3.5 rounded-[4px] border transition-transform duration-200 hover:scale-125"></span>
                    @endforeach
                </div>
            </div>
        </div>

        <div data-3d-scope class="rs-card rs-spotlight rs-enter rs-d2 grid grid-cols-1 items-center gap-4 p-5 sm:grid-cols-12 lg:col-span-5">
            <div class="flex flex-col gap-2 sm:col-span-5">
                <div class="rs-canvas-stage relative h-40 w-full sm:h-[162px]">
                    <canvas id="focusWebgl3d" data-rois-webgl data-shape="toroid" data-mood="calm" aria-label="Model 3D Fokus WebGL interaktif, geser untuk memutar 360 derajat"></canvas>
                    <span class="pointer-events-none absolute bottom-1.5 left-2 rs-mono text-[9.5px] text-[var(--rs-subtle)]">3D · Drag</span>
                </div>
                <div class="rs-chip-group w-full justify-between" role="group" aria-label="Ganti bentuk model 3D">
                    <button type="button" data-3d-shape="toroid" data-3d-target="focusWebgl3d" class="rs-chip-btn is-active flex-1">Toroid</button>
                    <button type="button" data-3d-shape="crystal" data-3d-target="focusWebgl3d" class="rs-chip-btn flex-1">Crystal</button>
                    <button type="button" data-3d-shape="liquid" data-3d-target="focusWebgl3d" class="rs-chip-btn flex-1">Liquid</button>
                </div>
            </div>
            <div class="flex flex-col justify-between gap-3 sm:col-span-7">
                <div class="flex items-center justify-between gap-2">
                    <h3 id="focusModeLabel" class="text-sm font-bold text-[var(--rs-ink)]">Sesi Fokus</h3>
                    <div class="inline-flex items-center gap-0.5 rounded-lg border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-0.5 text-[11px]">
                        <button type="button" onclick="setFocusPreset(25, 'Sesi Fokus')" class="focus-preset-btn rounded-md px-2 py-1 font-semibold" data-mins="25">25m</button>
                        <button type="button" onclick="setFocusPreset(50, 'Deep Work')" class="focus-preset-btn rounded-md px-2 py-1" data-mins="50">50m</button>
                        <button type="button" onclick="setFocusPreset(5, 'Istirahat')" class="focus-preset-btn rounded-md px-2 py-1" data-mins="5">5m</button>
                    </div>
                </div>
                <div class="flex items-baseline justify-between">
                    <span id="focusTimerDisplay" class="rs-mono text-4xl font-bold tracking-tight text-[var(--rs-ink)]">25:00</span>
                    <span id="focusTimerState" class="rs-pill">Siap</span>
                </div>
                <div class="h-1 w-full overflow-hidden rounded-full bg-[var(--rs-surface-3)]">
                    <div id="focusTimerBar" class="h-full rounded-full bg-[var(--rs-ink)] transition-all duration-500" style="width: 100%"></div>
                </div>
                <div class="flex items-center gap-2 pt-0.5">
                    <button type="button" id="focusStartPauseBtn" onclick="toggleFocusTimer()" class="rs-btn-primary flex-1 py-2 text-xs">Mulai Fokus</button>
                    <button type="button" onclick="resetFocusTimer()" class="rs-btn-ghost px-3 py-2 text-xs">Reset</button>
                </div>
            </div>
        </div>
    </section>

    {{-- Row 2: Executive Metric Strip --}}
    <section class="rs-card rs-enter rs-d3 grid grid-cols-1 divide-y divide-[var(--rs-border)] sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
        <a href="{{ route('dashboard', ['tab' => 'cashflows']) }}" class="group block p-5 no-underline transition hover:bg-[var(--rs-surface-2)]/60">
            <div class="flex items-center justify-between text-xs text-[var(--rs-muted)]"><span>Saldo Cashflow</span><span class="opacity-0 transition group-hover:opacity-100">→</span></div>
            <p class="rs-mono mt-2 text-2xl font-bold {{ $cashflowSummary['balance']['net'] >= 0 ? 'text-[var(--rs-ok)]' : 'text-[var(--rs-danger)]' }}"
               data-countup="{{ $cashflowSummary['balance']['net'] }}" data-prefix="Rp " data-format="id">Rp {{ number_format($cashflowSummary['balance']['net'], 0, ',', '.') }}</p>
            <p class="rs-mono mt-1.5 text-[11px] text-[var(--rs-subtle)]">Bln +{{ number_format($cashflowSummary['month']['income'], 0, ',', '.') }} / -{{ number_format($cashflowSummary['month']['expense'], 0, ',', '.') }}</p>
        </a>

        <a href="{{ route('dashboard', ['tab' => 'trades']) }}" class="group block p-5 no-underline transition hover:bg-[var(--rs-surface-2)]/60">
            <div class="flex items-center justify-between text-xs text-[var(--rs-muted)]"><span>Trading XAUUSD</span><span class="rs-mono text-[11px] text-[var(--rs-ok)]">{{ $tradeSummary['month']['win_rate'] }}% WR</span></div>
            <p class="rs-mono mt-2 text-2xl font-bold {{ $tradeSummary['month']['pnl'] >= 0 ? 'text-[var(--rs-ink)]' : 'text-[var(--rs-danger)]' }}">{{ $tradeSummary['month']['pnl'] >= 0 ? '+' : '' }}{{ number_format($tradeSummary['month']['pnl'], 2, '.', ',') }}</p>
            <p class="rs-mono mt-1.5 text-[11px] text-[var(--rs-subtle)]">W:{{ $tradeSummary['month']['wins'] }} · L:{{ $tradeSummary['month']['losses'] }} · BE:{{ $tradeSummary['month']['bes'] }}</p>
        </a>

        <a href="{{ route('dashboard', ['tab' => 'tasks']) }}" class="group block p-5 no-underline transition hover:bg-[var(--rs-surface-2)]/60">
            <div class="flex items-center justify-between text-xs text-[var(--rs-muted)]"><span>Tugas Pending</span><span class="rs-mono text-[11px] {{ $todayStats['urgent_tasks'] > 0 ? 'text-[var(--rs-danger)]' : 'text-[var(--rs-subtle)]' }}">{{ $todayStats['urgent_tasks'] }} mendesak</span></div>
            <p class="rs-mono mt-2 text-2xl font-bold text-[var(--rs-ink)]" data-countup="{{ $todayStats['pending_tasks'] }}">{{ $todayStats['pending_tasks'] }}</p>
            <p class="rs-mono mt-1.5 text-[11px] text-[var(--rs-subtle)]">Selesai {{ $donePct }}% dari {{ $tasks->count() }} total</p>
        </a>

        <a href="{{ route('dashboard', ['tab' => 'kingdom']) }}" class="group block p-5 no-underline transition hover:bg-[var(--rs-surface-2)]/60">
            <div class="flex items-center justify-between text-xs text-[var(--rs-muted)]"><span>Hari Ini &amp; Bisnis</span><span class="rs-mono text-[11px] text-[var(--rs-brass)]">{{ $kingdomSummary['open_count'] }} KJ</span></div>
            <p class="rs-mono mt-2 text-2xl font-bold text-[var(--rs-ink)]">{{ $todayStats['classes_today'] }} <span class="text-sm font-medium text-[var(--rs-muted)]">kelas</span> · {{ $todayStats['betta_due_today'] }} <span class="text-sm font-medium text-[var(--rs-muted)]">tank</span></p>
            <p class="rs-mono mt-1.5 text-[11px] text-[var(--rs-subtle)]">Omzet KJ bln Rp {{ number_format($kingdomSummary['month_amount'], 0, ',', '.') }}</p>
        </a>
    </section>

    {{-- Interactive 3D-Tilt Visual Studio Showcase --}}
    <section class="rs-enter rs-d3 grid grid-cols-1 gap-4 md:grid-cols-3" aria-label="Interactive Studios">
        <a href="{{ route('dashboard', ['tab' => 'trades']) }}" class="rs-showcase-card rs-tilt group">
            <img src="/media/studio-trading.jpg" alt="Studio Trading XAUUSD Gold" loading="lazy">
            <div class="rs-showcase-content">
                <div class="flex items-center justify-between">
                    <span class="rs-mono rounded-full border border-white/15 bg-black/50 px-2 py-0.5 text-[10px] font-semibold text-amber-200 backdrop-blur">XAU/USD · {{ $tradeSummary['month']['win_rate'] }}% WR</span>
                    <span class="text-xs text-white/60 transition group-hover:translate-x-0.5 group-hover:text-white">→</span>
                </div>
                <p class="mt-2 text-sm font-bold text-white">Trading Desk &amp; Jurnal</p>
                <p class="text-[11px] text-slate-300/85">PnL bln {{ $tradeSummary['month']['pnl'] >= 0 ? '+' : '' }}{{ number_format($tradeSummary['month']['pnl'], 2, '.', ',') }} · {{ $tradeSummary['total_count'] }} entry</p>
            </div>
        </a>

        <a href="{{ route('dashboard', ['tab' => 'lifestyle']) }}" class="rs-showcase-card rs-tilt group">
            <img src="/media/studio-workout.jpg" alt="Studio 3D Muscle Workout" loading="lazy">
            <div class="rs-showcase-content">
                <div class="flex items-center justify-between">
                    <span class="rs-mono rounded-full border border-white/15 bg-black/50 px-2 py-0.5 text-[10px] font-semibold text-sky-200 backdrop-blur">3D MUSCLE · {{ $lifestyleSummary['week']['workout_sessions'] }}x/7h</span>
                    <span class="text-xs text-white/60 transition group-hover:translate-x-0.5 group-hover:text-white">→</span>
                </div>
                <p class="mt-2 text-sm font-bold text-white">3D Muscle &amp; Workout Studio</p>
                <p class="text-[11px] text-slate-300/85">{{ $lifestyleSummary['week']['workout_minutes'] }}m latihan · {{ $lifestyleSummary['week']['gaming_minutes'] }}m gaming minggu ini</p>
            </div>
        </a>

        <a href="{{ route('dashboard', ['tab' => 'betta']) }}" class="rs-showcase-card rs-tilt group">
            <img src="/media/studio-betta.jpg" alt="Studio Aquarium Cupang Interaktif" loading="lazy">
            <div class="rs-showcase-content">
                <div class="flex items-center justify-between">
                    <span class="rs-mono rounded-full border border-white/15 bg-black/50 px-2 py-0.5 text-[10px] font-semibold {{ $todayStats['betta_due_today'] > 0 ? 'text-amber-300' : 'text-emerald-300' }} backdrop-blur">
                        {{ $todayStats['betta_due_today'] > 0 ? $todayStats['betta_due_today'] . ' TANK PERLU RAWAT' : 'AQUARIUM AMAN' }}
                    </span>
                    <span class="text-xs text-white/60 transition group-hover:translate-x-0.5 group-hover:text-white">→</span>
                </div>
                <p class="mt-2 text-sm font-bold text-white">Interactive Betta Aquarium</p>
                <p class="text-[11px] text-slate-300/85">Tap kaca untuk riak air &amp; cek jadwal rawat harian</p>
            </div>
        </a>
    </section>

    {{-- Row 3: Clean 2-Column Workspace Focus --}}
    <div class="rs-enter rs-d4 grid grid-cols-1 gap-5 lg:grid-cols-12">
        <div class="space-y-5 lg:col-span-7">
            <section class="rs-card p-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-[var(--rs-ink)]">Agenda Hari Ini</h3>
                        <p class="text-xs text-[var(--rs-muted)]">{{ $todayStats['today_label'] }}</p>
                    </div>
                    <a href="{{ route('dashboard', ['tab' => 'schedules']) }}" class="text-xs font-medium text-[var(--rs-muted)] transition hover:text-[var(--rs-ink)]">Semua jadwal →</a>
                </div>
                <div class="mt-4 space-y-2.5">
                    @forelse ($todayClasses as $cls)
                        @php $attSummary = $attendanceByCourse->get($cls->course_name); @endphp
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-3.5">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="rs-mono text-xs font-semibold text-[var(--rs-signal)]">{{ substr((string) $cls->start_time, 0, 5) }}–{{ substr((string) $cls->end_time, 0, 5) }}</span>
                                    @if ($cls->room_or_link)<span class="rounded-md border border-[var(--rs-border)] bg-[var(--rs-surface-1)] px-2 py-0.5 text-[11px] text-[var(--rs-muted)]">{{ $cls->room_or_link }}</span>@endif
                                </div>
                                <p class="mt-1 truncate text-sm font-semibold text-[var(--rs-ink)]">{{ $cls->course_name }}</p>
                                @if ($attSummary)<p class="rs-mono text-[11px] text-[var(--rs-subtle)]">Absensi {{ $attSummary['total_recorded'] }}/{{ $attSummary['target_meetings'] }} ({{ $attSummary['attendance_pct'] }}%)</p>@endif
                            </div>
                            @if ($attSummary && $attSummary['attended_today'])
                                <span class="rs-pill rs-pill-ok">Sudah Absen</span>
                            @else
                                <form method="POST" action="{{ route('dashboard.attendance.store') }}">
                                    @csrf
                                    <input type="hidden" name="redirect_tab" value="overview">
                                    <input type="hidden" name="class_schedule_id" value="{{ $cls->id }}">
                                    <input type="hidden" name="course_name" value="{{ $cls->course_name }}">
                                    <input type="hidden" name="status" value="hadir">
                                    <button type="submit" data-loading-label="Menyimpan…" class="rs-btn-ghost px-3 py-1.5 text-xs">Tandai Hadir</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="rs-empty">
                            <svg class="h-9 w-9 text-[var(--rs-subtle)]" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="m9 16 2 2 4-4"/></svg>
                            <p class="text-xs font-medium text-[var(--rs-ink)]">Tidak ada kelas terjadwal hari ini</p>
                            <p class="text-[11px] text-[var(--rs-muted)]">Waktu luang bisa dipakai untuk deep work atau menyelesaikan tugas.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="rs-card p-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-[var(--rs-ink)]">Tugas Terdekat</h3>
                        <p class="text-xs text-[var(--rs-muted)]">Maksimal 5 deadline terdekat</p>
                    </div>
                    <a href="{{ route('dashboard', ['tab' => 'tasks']) }}" class="text-xs font-medium text-[var(--rs-muted)] transition hover:text-[var(--rs-ink)]">Kelola tugas →</a>
                </div>
                <div class="mt-4 space-y-2.5">
                    @forelse ($upcomingTasks as $task)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-3.5">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="rs-pill">{{ $task->source }}</span>
                                    <span class="rs-mono text-[11px] {{ $task->deadline->isPast() ? 'font-semibold text-[var(--rs-danger)]' : 'text-[var(--rs-muted)]' }}">{{ $task->deadline->timezone('Asia/Jakarta')->format('d M · H:i') }} WIB</span>
                                </div>
                                <p class="mt-1 truncate text-sm font-semibold text-[var(--rs-ink)]">{{ $task->title }}@if($task->link)<a href="{{ $task->link }}" target="_blank" rel="noopener" class="ml-1 text-xs text-[var(--rs-signal)] hover:underline">↗</a>@endif</p>
                            </div>
                            <form method="POST" action="{{ route('dashboard.tasks.toggle', $task) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="redirect_tab" value="overview">
                                <button type="submit" data-loading-label="…" class="rs-btn-ghost px-3 py-1.5 text-xs">Selesai</button>
                            </form>
                        </div>
                    @empty
                        <div class="rs-empty">
                            <svg class="h-9 w-9 text-[var(--rs-ok)]" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg>
                            <p class="text-xs font-medium text-[var(--rs-ink)]">Semua tugas sudah bersih</p>
                            <p class="text-[11px] text-[var(--rs-muted)]">Belum ada deadline yang menunggu saat ini.</p>
                            <button type="button" onclick="openQuickCapture('task')" class="rs-btn-ghost mt-1 px-3 py-1.5 text-xs">+ Tambah Tugas Baru</button>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="rs-card p-5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-[var(--rs-ink)]">Arus Kas Terbaru</h3>
                    <a href="{{ route('dashboard', ['tab' => 'cashflows']) }}" class="text-xs font-medium text-[var(--rs-muted)] transition hover:text-[var(--rs-ink)]">Diagram &amp; laporan →</a>
                </div>
                <div class="mt-3 divide-y divide-[var(--rs-border)]">
                    @forelse ($recentCashflows as $cf)
                        <div class="flex items-center justify-between gap-3 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-[var(--rs-ink)]">{{ $cf->category }}@if($cf->notes)<span class="text-xs font-normal text-[var(--rs-muted)]"> · {{ $cf->notes }}</span>@endif</p>
                                <p class="rs-mono text-[11px] text-[var(--rs-subtle)]">{{ $cf->logged_at->timezone('Asia/Jakarta')->format('d M Y · H:i') }}</p>
                            </div>
                            <span class="rs-mono shrink-0 text-sm font-semibold {{ $cf->type === 'income' ? 'text-[var(--rs-ok)]' : 'text-[var(--rs-danger)]' }}">{{ $cf->type === 'income' ? '+' : '-' }}Rp {{ number_format($cf->amount, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <div class="rs-empty mt-2">
                            <p class="text-xs font-medium text-[var(--rs-ink)]">Belum ada catatan cashflow</p>
                            <button type="button" onclick="openQuickCapture('cashflow')" class="rs-btn-ghost mt-1 px-3 py-1.5 text-xs">+ Catat Transaksi</button>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="space-y-5 lg:col-span-5">
            <section class="rs-card p-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-[var(--rs-ink)]">Batas Pengeluaran</h3>
                    <a href="{{ route('dashboard', ['tab' => 'cashflows']) }}" class="text-xs font-medium text-[var(--rs-muted)] hover:text-[var(--rs-ink)]">Atur →</a>
                </div>
                <div class="mt-4 space-y-3.5">
                    @foreach ([$dailyMetric, $weeklyMetric, $budgetUsage['monthly']] as $metric)
                        @php $mColor = match ($metric['level']) { 'exceeded' => 'var(--rs-danger)', 'warning' => 'var(--rs-warn)', default => 'var(--rs-ok)' }; @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-[var(--rs-ink)]">{{ $metric['label'] }}</span>
                                <span class="rs-mono text-[11px] text-[var(--rs-muted)]">Rp {{ number_format($metric['spent'], 0, ',', '.') }} / {{ number_format($metric['limit'], 0, ',', '.') }}</span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-[var(--rs-surface-3)]">
                                <div class="nv-bar-fill h-full rounded-full" style="width: 0%; background: {{ $mColor }}" data-bar-width="{{ min(100, $metric['percentage']) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rs-card p-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-[var(--rs-ink)]">Perawatan Cupang</h3>
                    <a href="{{ route('dashboard', ['tab' => 'betta']) }}" class="text-xs font-medium text-[var(--rs-muted)] hover:text-[var(--rs-ink)]">Aquarium →</a>
                </div>
                <div class="mt-4 space-y-2.5">
                    @forelse ($todayBetta as $betta)
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[var(--rs-ink)]">{{ $betta->tank_name }}</p>
                                <p class="text-xs text-[var(--rs-warn)]">{{ $betta->activityLabel() }} · Jatuh tempo hari ini</p>
                            </div>
                            <form method="POST" action="{{ route('dashboard.betta.done', $betta) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="redirect_tab" value="overview">
                                <button type="submit" data-loading-label="…" class="rs-btn-ghost px-3 py-1.5 text-xs">Sudah</button>
                            </form>
                        </div>
                    @empty
                        <p class="rounded-xl border border-dashed border-[var(--rs-border)] py-5 text-center text-xs text-[var(--rs-muted)]">Semua tank aman untuk hari ini.</p>
                    @endforelse
                </div>
            </section>

            <section class="rs-card p-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-[var(--rs-ink)]">Order Kingdom Jockey</h3>
                    <a href="{{ route('dashboard', ['tab' => 'kingdom']) }}" class="text-xs font-medium text-[var(--rs-muted)] hover:text-[var(--rs-ink)]">Buka →</a>
                </div>
                <div class="mt-3 space-y-2">
                    @forelse ($activeKingdom as $order)
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[var(--rs-ink)]">{{ $order->title }}</p>
                                <p class="rs-mono text-xs text-[var(--rs-ok)]">Rp {{ number_format($order->amount, 0, ',', '.') }}</p>
                            </div>
                            <span class="rs-pill {{ $order->status === 'in_progress' ? 'rs-pill-signal' : 'rs-pill-warn' }}">{{ $order->status }}</span>
                        </div>
                    @empty
                        <p class="rounded-xl border border-dashed border-[var(--rs-border)] py-5 text-center text-xs text-[var(--rs-muted)]">Tidak ada order aktif.</p>
                    @endforelse
                </div>
            </section>

            @if ($highlightGoals->isNotEmpty())
            <section class="rs-card p-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-[var(--rs-ink)]">Progres Goals</h3>
                    <a href="{{ route('dashboard', ['tab' => 'goals']) }}" class="text-xs font-medium text-[var(--rs-muted)] hover:text-[var(--rs-ink)]">Goals &amp; AI →</a>
                </div>
                <div class="mt-4 space-y-3">
                    @foreach ($highlightGoals as $goal)
                        @php $gPct = $goal->progressPercentage(); $gColor = $goal->category === 'finance' ? 'var(--rs-ok)' : 'var(--rs-signal)'; @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="truncate font-medium text-[var(--rs-ink)]">{{ $goal->title }}</span>
                                <span class="rs-mono shrink-0 font-semibold" style="color: {{ $gColor }}">{{ $gPct }}%</span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-[var(--rs-surface-3)]">
                                <div class="nv-bar-fill h-full rounded-full" style="width: 0%; background: {{ $gColor }}" data-bar-width="{{ $gPct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
            @endif
        </div>
    </div>
</div>

<script>
(function initOverviewEngagement() {
    const ring = document.getElementById('dailyScoreRing');
    if (ring && ring.dataset.targetOffset) requestAnimationFrame(() => setTimeout(() => { ring.style.strokeDashoffset = ring.dataset.targetOffset; }, 120));
    const cdPill = document.getElementById('heroLiveCountdownPill'), cdVal = document.getElementById('heroLiveCountdownVal');
    if (cdPill && cdVal && cdPill.dataset.targetIso) {
        const targetMs = Date.parse(cdPill.dataset.targetIso);
        function tickCd() {
            if (Number.isNaN(targetMs)) return;
            const diff = Math.max(0, Math.floor((targetMs - Date.now()) / 1000));
            if (diff === 0) { cdVal.textContent = 'Sekarang'; return; }
            const d = Math.floor(diff / 86400), h = Math.floor((diff % 86400) / 3600), m = Math.floor((diff % 3600) / 60), s = diff % 60;
            cdVal.textContent = d > 0 ? `${d}h ${h}j` : (h > 0 ? `${h}j ${m}m` : `${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`);
        }
        tickCd(); setInterval(tickCd, 1000);
    }
})();

(function initFocusTimer() {
    const KEY = 'rois_focus_timer_v1';
    let st = { durationSec: 1500, remainingSec: 1500, endAtMs: null, running: false, label: 'Sesi Fokus' };
    try {
        const raw = localStorage.getItem(KEY);
        if (raw) {
            const p = JSON.parse(raw);
            if (p && typeof p.durationSec === 'number') {
                st = { ...st, ...p };
                if (st.running && st.endAtMs) {
                    st.remainingSec = Math.max(0, Math.ceil((st.endAtMs - Date.now()) / 1000));
                    if (st.remainingSec === 0) { st.running = false; st.endAtMs = null; }
                }
            }
        }
    } catch (e) {}
    function save() { try { localStorage.setItem(KEY, JSON.stringify(st)); } catch (e) {} }
    function bell() {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext; if (!Ctx) return;
            const ctx = new Ctx();
            [523.25, 659.25].forEach((f, i) => {
                const o = ctx.createOscillator(), g = ctx.createGain();
                o.type = 'sine'; o.frequency.value = f;
                g.gain.setValueAtTime(0.07, ctx.currentTime + i * 0.16);
                g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + i * 0.16 + 0.45);
                o.connect(g); g.connect(ctx.destination);
                o.start(ctx.currentTime + i * 0.16); o.stop(ctx.currentTime + i * 0.16 + 0.46);
            });
        } catch (e) {}
    }
    function render() {
        const disp = document.getElementById('focusTimerDisplay'), badge = document.getElementById('focusTimerState'), btn = document.getElementById('focusStartPauseBtn'), lbl = document.getElementById('focusModeLabel'), bar = document.getElementById('focusTimerBar');
        if (!disp || !btn) return;
        window.__roisFocusActive = st.running;
        const m = Math.floor(st.remainingSec / 60), s = st.remainingSec % 60;
        disp.textContent = `${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
        if (lbl) lbl.textContent = st.label;
        if (badge) {
            badge.textContent = st.running ? 'Aktif' : (st.remainingSec === 0 ? 'Selesai' : 'Siap');
            badge.className = 'rs-pill ' + (st.running ? 'rs-pill-brass' : (st.remainingSec === 0 ? 'rs-pill-ok' : ''));
        }
        btn.textContent = st.running ? 'Jeda' : (st.remainingSec === 0 ? 'Ulangi' : 'Mulai Fokus');
        if (bar) bar.style.width = `${st.durationSec > 0 ? Math.round((st.remainingSec / st.durationSec) * 100) : 0}%`;
        document.querySelectorAll('.focus-preset-btn').forEach((b) => {
            const on = parseInt(b.dataset.mins, 10) * 60 === st.durationSec;
            b.style.background = on ? 'var(--rs-surface-1)' : 'transparent';
            b.style.color = on ? 'var(--rs-ink)' : 'var(--rs-muted)';
        });
    }
    window.setFocusPreset = (mins, label) => { st = { durationSec: mins*60, remainingSec: mins*60, endAtMs: null, running: false, label }; save(); render(); };
    window.toggleFocusTimer = () => {
        if (st.remainingSec <= 0) st.remainingSec = st.durationSec;
        if (st.running) { st.remainingSec = Math.max(0, Math.ceil((st.endAtMs - Date.now()) / 1000)); st.running = false; st.endAtMs = null; }
        else { st.endAtMs = Date.now() + st.remainingSec * 1000; st.running = true; }
        save(); render();
    };
    window.resetFocusTimer = () => { st.running = false; st.endAtMs = null; st.remainingSec = st.durationSec; save(); render(); };
    setInterval(() => {
        if (!st.running || !st.endAtMs) return;
        const left = Math.max(0, Math.ceil((st.endAtMs - Date.now()) / 1000));
        if (left !== st.remainingSec) {
            st.remainingSec = left;
            if (left === 0) { st.running = false; st.endAtMs = null; bell(); window.showToast && window.showToast('Sesi fokus selesai!', 'success'); }
            save(); render();
        }
    }, 500);
    render();
})();
</script>
