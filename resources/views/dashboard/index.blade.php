@extends('layouts.app')

@section('title', 'Dashboard — rois-os')

@section('content')
<script>document.addEventListener('keydown',function(e){if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='j'){e.preventDefault();location.href='{{ route('dashboard', ['tab' => 'input']) }}';}});</script>
@php
    $dailyMetric = $budgetUsage['daily'];

    $pageMetaMap = [
        'overview' => ['title' => 'Dashboard Overview', 'subtitle' => 'Ringkasan harian bersih — kuliah, keuangan, trading & bisnis', 'input_section' => 'cashflows'],
        'input' => ['title' => 'Input Center', 'subtitle' => 'Pusat input data terpisah agar tampilan dashboard tetap bersih', 'input_section' => $activeSection],
        'tasks' => ['title' => 'Daftar Tugas', 'subtitle' => 'Pantau tugas kuliah & pribadi dengan status cepat', 'input_section' => 'tasks'],
        'schedules' => ['title' => 'Jadwal Kuliah', 'subtitle' => 'Jadwal kelas rutin mingguan (WIB)', 'input_section' => 'schedules'],
        'attendance' => ['title' => 'Absensi 15 Pertemuan', 'subtitle' => 'Monitoring kehadiran per mata kuliah', 'input_section' => 'attendance'],
        'betta' => ['title' => 'Perawatan Cupang', 'subtitle' => 'Status tank & rutinitas perawatan hari ini', 'input_section' => 'betta'],
        'calendar' => ['title' => 'Kalender Terpadu', 'subtitle' => 'Gabungan jadwal kuliah, tugas, & perawatan cupang', 'input_section' => 'tasks'],
        'cashflows' => ['title' => 'Cashflow & Budget Control', 'subtitle' => 'Diagram arus kas, statistik bulanan, & batas pengeluaran', 'input_section' => 'cashflows'],
        'trades' => ['title' => 'Jurnal Trading XAUUSD', 'subtitle' => 'Rekap performa, win rate, & catatan setup trading', 'input_section' => 'trades'],
        'goals' => ['title' => 'Goals & DeepSeek AI Coach', 'subtitle' => 'Target tabungan/investasi, ilmu, & evaluasi AI live', 'input_section' => 'goals'],
        'lifestyle' => ['title' => 'Workout & Game', 'subtitle' => 'Keseimbangan aktivitas fisik dan gaming timebox', 'input_section' => 'lifestyle'],
        'kingdom' => ['title' => 'Kingdom Jockey', 'subtitle' => 'Monitor order, omzet, & integrasi webhook bisnis', 'input_section' => 'kingdom'],
        'notes' => ['title' => 'Second Brain & Catatan', 'subtitle' => 'Arsip catatan cepat, ide, dan referensi tagged', 'input_section' => 'notes'],
    ];

    $pageMeta = $pageMetaMap[$activeTab] ?? $pageMetaMap['overview'];

    $sidebarGroups = [
        [
            'title' => 'Utama',
            'items' => [
                ['key' => 'overview', 'label' => 'Overview', 'count' => null, 'is_input' => false],
                ['key' => 'input', 'label' => 'Input Data', 'count' => null, 'is_input' => true],
            ],
        ],
        [
            'title' => 'Kuliah & Jadwal',
            'items' => [
                ['key' => 'tasks', 'label' => 'Tugas', 'count' => $todayStats['pending_tasks'], 'alert' => $todayStats['urgent_tasks'] > 0],
                ['key' => 'schedules', 'label' => 'Jadwal Kuliah', 'count' => $todayStats['active_schedules']],
                ['key' => 'attendance', 'label' => 'Absensi 15', 'count' => $attendanceCourseCount],
                ['key' => 'calendar', 'label' => 'Kalender', 'count' => $todayStats['pending_tasks'] + $todayStats['classes_today'] + $todayStats['betta_due_today']],
            ],
        ],
        [
            'title' => 'Keuangan & Bisnis',
            'items' => [
                ['key' => 'cashflows', 'label' => 'Cashflow', 'count' => $cashflowSummary['total_count'], 'alert' => $dailyMetric['level'] === 'exceeded'],
                ['key' => 'trades', 'label' => 'Trading', 'count' => $tradeSummary['total_count']],
                ['key' => 'kingdom', 'label' => 'Kingdom Jockey', 'count' => $kingdomSummary['open_count']],
            ],
        ],
        [
            'title' => 'Personal & Brain',
            'items' => [
                ['key' => 'goals', 'label' => 'Goals & AI', 'count' => $goalsSummary['active_count']],
                ['key' => 'betta', 'label' => 'Cupang', 'count' => $todayStats['betta_due_today'], 'alert' => $todayStats['betta_due_today'] > 0],
                ['key' => 'lifestyle', 'label' => 'Workout & Game', 'count' => $lifestyleSummary['week']['workout_sessions'] + $lifestyleSummary['week']['gaming_sessions']],
                ['key' => 'notes', 'label' => 'Catatan', 'count' => $notesCount],
            ],
        ],
    ];
@endphp

<div class="relative z-10 flex min-h-screen">
    @include('partials.rois-sidebar', ['activeTab' => $activeTab, 'icsConfigured' => $icsConfigured])

    {{-- Main Workspace Column --}}
    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Sticky Workspace Header --}}
        <header class="nv-nav sticky top-0 z-40">
            <div class="mx-auto flex h-16 max-w-[1280px] items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    {{-- Animated Mobile Slidebar Trigger --}}
                    <button
                        type="button"
                        id="mobileMenuToggle"
                        onclick="toggleMobileSidebar()"
                        aria-label="Buka Sidebar"
                        aria-expanded="false"
                        class="flex h-10 w-10 shrink-0 flex-col items-center justify-center gap-[4px] rounded-xl border border-nova-border bg-nova-bg2 text-nova-text2 transition hover:border-nova-sky hover:text-nova-text lg:hidden"
                    >
                        <span class="nv-burger-line nv-burger-top"></span>
                        <span class="nv-burger-line nv-burger-mid"></span>
                        <span class="nv-burger-line nv-burger-bot"></span>
                    </button>

                    <div class="min-w-0">
                        <h1 class="font-display truncate text-base font-bold text-nova-text sm:text-lg">{{ $pageMeta['title'] }}</h1>
                        <p class="hidden truncate text-[11px] text-nova-text2 sm:block">{{ $pageMeta['subtitle'] }}</p>
                    </div>
                </div>

                {{-- Top Quick Actions --}}
                <div class="flex shrink-0 items-center gap-2">
                    <span class="nv-header-date-pill hidden md:flex items-center gap-2 rounded-full border border-nova-border bg-nova-bg2/90 px-3 py-1.5 text-[11px] text-nova-text2 xl:inline-flex">
                        <span class="h-1.5 w-1.5 rounded-full bg-nova-green"></span>
                        <span>{{ $todayStats['today_label'] }} &bull; {{ $now->format('H:i') }} WIB</span>
                        <span class="text-nova-border2">|</span>
                        <span class="font-semibold {{ $cashflowSummary['balance']['net'] >= 0 ? 'text-nova-green' : 'text-nova-red' }}">
                            Rp {{ number_format($cashflowSummary['balance']['net'], 0, ',', '.') }}
                        </span>
                    </span>

                    @if ($kingdomAdminUrl !== '' || $kingdomUrl !== '')
                        <a
                            href="{{ $kingdomAdminUrl !== '' ? $kingdomAdminUrl : $kingdomUrl }}"
                            target="_blank"
                            rel="noopener"
                            class="nv-btn-ghost hidden items-center gap-1.5 px-3 py-2 text-xs font-medium text-nova-sky2 sm:inline-flex"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 4l3 12h14l3-12-6 7-4-7-4 7-6-7z" />
                            </svg>
                            <span>KJ Web</span>
                        </a>
                    @endif

                    {{-- Quick Command Bar (Ctrl+K) --}}
                    <button
                        type="button"
                        id="commandPaletteTrigger"
                        onclick="openCommandPalette()"
                        title="Pintasan Cepat (Ctrl+K)"
                        class="nv-btn-ghost hidden items-center gap-2 px-3 py-1.5 text-xs sm:inline-flex"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8" />
                            <line x1="21" y1="21" x2="16.65" y2="16.65" />
                        </svg>
                        <span>Cari Cepat</span>
                        <kbd class="rounded border border-nova-border2 bg-nova-bg3 px-1.5 py-0.5 font-mono text-[10px] text-nova-text3">Ctrl K</kbd>
                    </button>

                    {{-- Light / Dark Theme Toggle --}}
                    <button
                        type="button"
                        id="themeToggleBtn"
                        onclick="toggleRoisTheme()"
                        title="Ganti Mode Terang / Gelap"
                        aria-label="Ganti Mode Terang atau Gelap"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-nova-border2 bg-nova-bg2 text-nova-text2 transition duration-300 hover:border-nova-sky hover:text-nova-sky2"
                    >
                        <span class="theme-icon-sun" aria-hidden="true">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="4" />
                                <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                            </svg>
                        </span>
                        <span class="theme-icon-moon" aria-hidden="true">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                            </svg>
                        </span>
                    </button>

                    @if ($activeTab === 'input')
                        <a
                            href="{{ route('dashboard', ['tab' => 'overview']) }}"
                            class="nv-btn-ghost inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="19" y1="12" x2="5" y2="12" />
                                <polyline points="12 19 5 12 12 5" />
                            </svg>
                            <span>Lihat Dashboard</span>
                        </a>
                    @else
                        <a
                            href="{{ route('dashboard', ['tab' => 'input', 'section' => $pageMeta['input_section']]) }}"
                            class="nv-btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" y1="5" x2="12" y2="19" />
                                <line x1="5" y1="12" x2="19" y2="12" />
                            </svg>
                            <span>Input Data</span>
                        </a>
                    @endif
                </div>
            </div>
        </header>

        {{-- Main View Container --}}
        <main class="mx-auto w-full max-w-[1280px] flex-1 px-4 pb-28 pt-5 sm:px-6 lg:pb-12 lg:px-8">
            @if (session('success'))
                <div class="silk-reveal mb-5 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-nova-green/40 bg-nova-green/10 px-4 py-3 text-sm text-nova-green">
                    <span>{{ session('success') }}</span>
                    @if ($activeTab === 'input' && session('view_tab'))
                        <a href="{{ route('dashboard', ['tab' => session('view_tab')]) }}"
                           class="inline-flex items-center gap-1 rounded-lg border border-nova-green/40 bg-nova-green/15 px-3 py-1 text-xs font-semibold text-nova-green transition hover:bg-nova-green/25">
                            Lihat Hasil di Dashboard &rarr;
                        </a>
                    @endif
                </div>
            @endif

            @if (session('error'))
                <div class="silk-reveal mb-5 rounded-xl border border-nova-red/40 bg-nova-red/10 px-4 py-3 text-sm text-nova-red">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="silk-reveal mb-5 rounded-xl border border-nova-amber/40 bg-nova-amber/10 px-4 py-3 text-sm text-nova-amber">
                    <ul class="list-disc space-y-0.5 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="tab-panel-animate {{ $activeTab === 'overview' ? '' : 'nv-card p-4 sm:p-6' }}">
                @include("dashboard.partials.{$activeTab}")
            </div>
        </main>
    </div>
</div>


</div>

    </div>
</div>

{{-- Quick Spotlight Command Palette Modal (Ctrl+K) --}}
<div
    id="commandPaletteModal"
    class="fixed inset-0 z-[110] hidden items-start justify-center bg-slate-900/45 px-4 pt-20 backdrop-blur-sm dark:bg-black/65"
    onclick="if (event.target === this) closeCommandPalette()"
>
    <div class="nv-card w-full max-w-lg overflow-hidden shadow-2xl">
        <div class="flex items-center gap-2.5 border-b border-nova-border px-4 py-3">
            <svg class="h-4 w-4 shrink-0 text-nova-sky2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input
                type="text"
                id="commandPaletteSearch"
                placeholder="Ketik tujuan: kalender, input cashflow, tugas, tema..."
                oninput="filterCommandPalette(this.value)"
                class="w-full bg-transparent text-sm text-nova-text placeholder-nova-text3 focus:outline-none"
            >
            <button type="button" onclick="closeCommandPalette()" class="rounded border border-nova-border px-2 py-0.5 text-[10px] font-semibold text-nova-text3">ESC</button>
        </div>

        <div id="commandPaletteList" class="max-h-72 space-y-1 overflow-y-auto p-2.5"></div>
    </div>
</div>

<script>
    let savedScrollY = 0;

    function toggleDesktopSidebar() {
        const root = document.documentElement;
        const collapsed = root.classList.toggle('sidebar-collapsed');
        localStorage.setItem('rois_sidebar_collapsed', collapsed ? '1' : '0');

        setTimeout(() => {
            window.dispatchEvent(new Event('resize'));
        }, 480);
    }

    function openMobileSidebar() {
        if (document.body.classList.contains('sidebar-mobile-open')) return;
        savedScrollY = window.scrollY;
        document.body.style.position = 'fixed';
        document.body.style.top = `-${savedScrollY}px`;
        document.body.style.width = '100%';
        document.body.classList.add('sidebar-mobile-open');

        const toggleBtn = document.getElementById('mobileMenuToggle');
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
    }

    function closeMobileSidebar() {
        if (!document.body.classList.contains('sidebar-mobile-open')) return;
        document.body.classList.remove('sidebar-mobile-open');
        document.body.style.position = '';
        document.body.style.top = '';
        document.body.style.width = '';
        window.scrollTo({ top: savedScrollY, behavior: 'instant' });

        const toggleBtn = document.getElementById('mobileMenuToggle');
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
    }

    function toggleMobileSidebar() {
        if (document.body.classList.contains('sidebar-mobile-open')) {
            closeMobileSidebar();
        } else {
            openMobileSidebar();
        }
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeMobileSidebar();
        }
    });

    (function enableSidebarTouchSwipe() {
        const sidebar = document.getElementById('appSidebar');
        if (!sidebar) return;

        let startX = null;
        sidebar.addEventListener('touchstart', (e) => {
            startX = e.touches[0]?.clientX ?? null;
        }, { passive: true });

        sidebar.addEventListener('touchend', (e) => {
            if (startX === null) return;
            const endX = e.changedTouches[0]?.clientX ?? startX;
            if (endX - startX < -55) {
                closeMobileSidebar();
            }
            startX = null;
        }, { passive: true });
    })();

    // Live Precision Reminder Watcher (triggers exact m-5..d-30 checkpoints while dashboard stays open)
    (function startPrecisionReminderWatcher() {
        const tickEndpoint = @json(route('dashboard.reminders.tick'));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        let nextCheckpoint = @json($nextReminderCheckpoint);
        let timerId = null;

        function showLiveReminderToast(messages) {
            if (!Array.isArray(messages) || messages.length === 0) return;

            let toast = document.getElementById('liveReminderToast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'liveReminderToast';
                toast.className = 'fixed right-4 top-20 z-[100] max-w-sm rounded-2xl border border-nova-amber/50 bg-nova-bg2 p-4 text-xs text-nova-text shadow-xl transition-all duration-300';
                document.body.appendChild(toast);
            }

            toast.textContent = '';
            const title = document.createElement('p');
            title.className = 'font-display font-bold text-nova-amber';
            title.textContent = 'Pengingat Mendesak Terkirim (Telegram / WA)';
            toast.appendChild(title);

            messages.forEach((msg) => {
                const row = document.createElement('p');
                row.className = 'mt-1 text-nova-text2';
                row.textContent = '• ' + msg;
                toast.appendChild(row);
            });

            setTimeout(() => {
                toast?.remove();
            }, 9000);
        }

        function scheduleNext(cp) {
            if (timerId) clearTimeout(timerId);
            if (!cp || typeof cp.trigger_in_seconds !== 'number') return;

            // Avoid idle polling when next checkpoint is > 1 hour out (handled by server cron).
            if (cp.trigger_in_seconds > 3600) {
                return;
            }

            // If browser tab is backgrounded and alert is > 2m away, defer until tab returns.
            if (document.hidden && cp.trigger_in_seconds > 120) {
                return;
            }

            const waitSeconds = Math.min(300, Math.max(1, cp.trigger_in_seconds));
            timerId = setTimeout(runTick, waitSeconds * 1000);
        }

        async function runTick() {
            try {
                const res = await fetch(tickEndpoint, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.notified > 0 && Array.isArray(data.messages)) {
                    showLiveReminderToast(data.messages);
                }
                nextCheckpoint = data.next_checkpoint || null;
                scheduleNext(nextCheckpoint);
            } catch (e) {
                console.debug('Reminder watcher tick error:', e);
            }
        }

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && nextCheckpoint) {
                scheduleNext(nextCheckpoint);
            }
        });

        if (nextCheckpoint) {
            scheduleNext(nextCheckpoint);
        }
    })();

    // Subtle Calm Completion Sparkle Burst
    window.spawnCompletionSparkle = function () {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const canvas = document.createElement('canvas');
        canvas.className = 'pointer-events-none fixed inset-0 z-[120]';
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
        document.body.appendChild(canvas);

        const ctx = canvas.getContext('2d');
        const colors = ['#3A86C8', '#2BA878', '#D98E2B', '#6D74C7'];
        const particles = Array.from({ length: 24 }, (_, idx) => ({
            x: canvas.width / 2 + (Math.random() - 0.5) * 140,
            y: canvas.height * 0.25,
            vx: (Math.random() - 0.5) * 8,
            vy: -4 - Math.random() * 5,
            size: 4 + Math.random() * 4,
            color: colors[idx % colors.length],
            alpha: 1,
        }));

        function tickFrame() {
            if (!ctx) return;
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            let alive = false;
            particles.forEach((p) => {
                p.x += p.vx;
                p.y += p.vy;
                p.vy += 0.24;
                p.alpha -= 0.022;
                if (p.alpha > 0) {
                    alive = true;
                    ctx.globalAlpha = p.alpha;
                    ctx.fillStyle = p.color;
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.size / 2, 0, Math.PI * 2);
                    ctx.fill();
                }
            });

            if (alive) {
                requestAnimationFrame(tickFrame);
            } else {
                canvas.remove();
            }
        }

        requestAnimationFrame(tickFrame);
    };

    // Trigger calm sparkle once when flash message confirms task/goal/attendance completion
    (function triggerCelebrationOnSuccess() {
        const flashMsg = @json((string) session('success', ''));
        if (!flashMsg) return;
        if (/(selesai|hadir|sudah|tercapai|done|completed)/i.test(flashMsg)) {
            setTimeout(() => window.spawnCompletionSparkle(), 180);
        }
    })();

    // Spotlight Quick Command Palette (Ctrl+K / Cmd+K)
    (function initCommandPalette() {
        const commands = [
            { label: 'Buka Dashboard Overview', group: 'Tampilan', url: @json(route('dashboard', ['tab' => 'overview'])) },
            { label: 'Buka Kalender & Salin Jadwal WA', group: 'Tampilan', url: @json(route('dashboard', ['tab' => 'calendar'])) },
            { label: 'Buka Cashflow Diagram & Budget', group: 'Tampilan', url: @json(route('dashboard', ['tab' => 'cashflows'])) },
            { label: 'Buka Tugas, Janji & Urgent', group: 'Tampilan', url: @json(route('dashboard', ['tab' => 'tasks'])) },
            { label: 'Buka Absensi 15 Pertemuan', group: 'Tampilan', url: @json(route('dashboard', ['tab' => 'attendance'])) },
            { label: 'Buka Jadwal Kuliah', group: 'Tampilan', url: @json(route('dashboard', ['tab' => 'schedules'])) },
            { label: 'Buka Trading XAUUSD', group: 'Tampilan', url: @json(route('dashboard', ['tab' => 'trades'])) },
            { label: 'Buka Kingdom Jockey', group: 'Tampilan', url: @json(route('dashboard', ['tab' => 'kingdom'])) },
            { label: 'Buka Goals & DeepSeek AI Coach', group: 'Tampilan', url: @json(route('dashboard', ['tab' => 'goals'])) },
            { label: 'Buka Perawatan Cupang', group: 'Tampilan', url: @json(route('dashboard', ['tab' => 'betta'])) },
            { label: 'Buka Workout & Game', group: 'Tampilan', url: @json(route('dashboard', ['tab' => 'lifestyle'])) },
            { label: 'Buka Second Brain / Catatan', group: 'Tampilan', url: @json(route('dashboard', ['tab' => 'notes'])) },
            { label: '+ Input Transaksi Cashflow', group: 'Input Center', url: @json(route('dashboard', ['tab' => 'input', 'section' => 'cashflows'])) },
            { label: '+ Tambah Tugas / Janji / Urgent', group: 'Input Center', url: @json(route('dashboard', ['tab' => 'input', 'section' => 'tasks'])) },
            { label: '+ Catat Jurnal Trading', group: 'Input Center', url: @json(route('dashboard', ['tab' => 'input', 'section' => 'trades'])) },
            { label: '+ Catat Presensi Kuliah', group: 'Input Center', url: @json(route('dashboard', ['tab' => 'input', 'section' => 'attendance'])) },
            { label: 'Ganti Mode Terang / Gelap', group: 'Tema', action: 'theme' },
        ];

        const modal = document.getElementById('commandPaletteModal');
        const input = document.getElementById('commandPaletteSearch');
        const listEl = document.getElementById('commandPaletteList');

        window.renderCommandItems = function (query) {
            if (!listEl) return;
            const q = (query || '').trim().toLowerCase();
            const filtered = commands.filter((cmd) => !q || cmd.label.toLowerCase().includes(q) || cmd.group.toLowerCase().includes(q));
            listEl.textContent = '';

            if (filtered.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'py-6 text-center text-xs text-nova-text3';
                empty.textContent = 'Pintasan tidak ditemukan.';
                listEl.appendChild(empty);
                return;
            }

            filtered.forEach((cmd) => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-left text-xs transition hover:bg-nova-bg3';

                const left = document.createElement('span');
                left.className = 'font-medium text-nova-text';
                left.textContent = cmd.label;

                const right = document.createElement('span');
                right.className = 'rounded-full border border-nova-border bg-nova-bg3 px-2 py-0.5 text-[10px] text-nova-text2';
                right.textContent = cmd.group;

                item.appendChild(left);
                item.appendChild(right);

                item.addEventListener('click', () => {
                    closeCommandPalette();
                    if (cmd.action === 'theme' && typeof toggleRoisTheme === 'function') {
                        toggleRoisTheme();
                    } else if (cmd.url) {
                        window.location.href = cmd.url;
                    }
                });

                listEl.appendChild(item);
            });
        };

        window.filterCommandPalette = function (val) {
            window.renderCommandItems(val);
        };

        window.openCommandPalette = function () {
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            window.renderCommandItems('');
            if (input) {
                input.value = '';
                setTimeout(() => input.focus(), 40);
            }
        };

        window.closeCommandPalette = function () {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        if (input) {
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    const firstBtn = listEl?.querySelector('button');
                    if (firstBtn) {
                        firstBtn.click();
                    }
                }
            });
        }

        document.addEventListener('keydown', function (event) {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                if (modal && modal.classList.contains('hidden')) {
                    openCommandPalette();
                } else {
                    closeCommandPalette();
                }
            } else if (event.key === 'Escape') {
                closeCommandPalette();
            }
        });
    })();
</script>
@endsection
