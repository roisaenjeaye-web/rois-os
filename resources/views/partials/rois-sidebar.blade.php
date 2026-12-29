@php
    $activeTab = $activeTab ?? null;
    $activeCmdRoute = $activeCmdRoute ?? (request()->route()?->getName() ?? '');
    $isCmdMode = str_starts_with((string) $activeCmdRoute, 'command.');
    $icsConfigured = $icsConfigured ?? null;

    $personalGroups = [
        ['title' => 'Harian', 'items' => [
            ['key' => 'overview', 'label' => 'Overview', 'count' => null],
            ['key' => 'tasks', 'label' => 'Tugas', 'count' => $todayStats['pending_tasks'] ?? null, 'alert' => ($todayStats['urgent_tasks'] ?? 0) > 0],
            ['key' => 'calendar', 'label' => 'Kalender', 'count' => isset($todayStats) ? ($todayStats['pending_tasks'] + $todayStats['classes_today'] + $todayStats['betta_due_today']) : null],
        ]],
        ['title' => 'Kampus', 'items' => [
            ['key' => 'schedules', 'label' => 'Jadwal Kuliah', 'count' => $todayStats['active_schedules'] ?? null],
            ['key' => 'attendance', 'label' => 'Absensi 15', 'count' => $attendanceCourseCount ?? null],
        ]],
        ['title' => 'Finansial & Bisnis', 'items' => [
            ['key' => 'cashflows', 'label' => 'Cashflow', 'count' => $cashflowSummary['total_count'] ?? null, 'alert' => ($budgetUsage['daily']['level'] ?? '') === 'exceeded'],
            ['key' => 'trades', 'label' => 'Trading XAU', 'count' => $tradeSummary['total_count'] ?? null],
            ['key' => 'kingdom', 'label' => 'Kingdom Jockey', 'count' => $kingdomSummary['open_count'] ?? null],
        ]],
        ['title' => 'Personal', 'items' => [
            ['key' => 'goals', 'label' => 'Goals & AI', 'count' => $goalsSummary['active_count'] ?? null],
            ['key' => 'betta', 'label' => 'Cupang', 'count' => $todayStats['betta_due_today'] ?? null, 'alert' => ($todayStats['betta_due_today'] ?? 0) > 0],
            ['key' => 'lifestyle', 'label' => 'Workout & Game', 'count' => isset($lifestyleSummary) ? ($lifestyleSummary['week']['workout_sessions'] + $lifestyleSummary['week']['gaming_sessions']) : null],
            ['key' => 'notes', 'label' => 'Catatan', 'count' => $notesCount ?? null],
        ]],
    ];

    $serverLinks = [
        ['label' => 'Overview', 'url' => route('command.overview'), 'active' => $activeCmdRoute === 'command.overview', 'icon' => 'grid'],
        ['label' => 'VPS & Docker', 'url' => route('command.vps'), 'active' => $activeCmdRoute === 'command.vps', 'icon' => 'server'],
        ['label' => 'Security & 2FA', 'url' => route('command.security'), 'active' => $activeCmdRoute === 'command.security', 'icon' => 'shield'],
        ['label' => 'Ops & Backups', 'url' => route('command.ops'), 'active' => $activeCmdRoute === 'command.ops', 'icon' => 'cog'],
        ['label' => 'Developer & API', 'url' => route('command.developer'), 'active' => $activeCmdRoute === 'command.developer', 'icon' => 'code'],
    ];
@endphp

<div id="sidebarBackdrop" class="nv-sidebar-backdrop lg:hidden" onclick="closeMobileSidebar()" aria-hidden="true"></div>

<aside id="appSidebar" class="rs-sidebar" aria-label="Navigasi Utama rois-os">
    <div class="flex h-[58px] shrink-0 items-center justify-between gap-2 border-b border-[var(--rs-border)] px-3.5">
        <a href="{{ $isCmdMode ? route('command.overview') : route('dashboard') }}" class="flex min-w-0 items-center gap-2.5 text-sm font-bold tracking-tight text-[var(--rs-ink)] no-underline">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[var(--rs-cta-bg)] text-xs font-extrabold text-[var(--rs-cta-ink)]">R</span>
            <span class="rs-sb-hide truncate">rois-os</span>
        </a>
        <button type="button" onclick="toggleSidebarCollapse()" title="Lipat Sidebar" aria-label="Lipat atau buka sidebar"
                class="hidden lg:inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-[var(--rs-subtle)] transition hover:bg-[var(--rs-surface-2)] hover:text-[var(--rs-ink)]">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
        </button>
        <button type="button" onclick="closeMobileSidebar()" aria-label="Tutup menu"
                class="inline-flex lg:hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[var(--rs-muted)] hover:bg-[var(--rs-surface-2)]">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>

    {{-- Clean 2-Mode Workspace Switcher --}}
    <div class="shrink-0 px-3 pt-3 pb-2">
        <div class="rs-mode-switch" role="tablist" aria-label="Pilih Workspace">
            <a href="{{ route('dashboard') }}" role="tab" aria-selected="{{ !$isCmdMode ? 'true' : 'false' }}"
               class="rs-mode-btn {{ !$isCmdMode ? 'is-active' : '' }}" title="Personal OS">
                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                <span>Personal</span>
            </a>
            <a href="{{ route('command.overview') }}" role="tab" aria-selected="{{ $isCmdMode ? 'true' : 'false' }}"
               class="rs-mode-btn {{ $isCmdMode ? 'is-active' : '' }}" title="Server Command Center">
                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="8" rx="2"/><rect x="2" y="13" width="20" height="8" rx="2"/></svg>
                <span>Command</span>
            </a>
        </div>
    </div>

    <nav class="no-scrollbar flex-1 space-y-3 overflow-y-auto px-3 py-2" aria-label="Menu Modul">
        @if (!$isCmdMode)
            @foreach ($personalGroups as $group)
                <div>
                    <p class="rs-sb-group-label">{{ $group['title'] }}</p>
                    <div class="space-y-0.5">
                        @foreach ($group['items'] as $item)
                            @php $isActive = ($activeTab === $item['key']); $hasAlert = !empty($item['alert']); @endphp
                            <a href="{{ route('dashboard', ['tab' => $item['key']]) }}"
                               onclick="if(window.innerWidth<1024)closeMobileSidebar();"
                               title="{{ $item['label'] }}"
                               class="rs-sb-item {{ $isActive ? 'is-active' : '' }}">
                                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    @switch($item['key'])
                                        @case('overview')<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>@break
                                        @case('tasks')<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>@break
                                        @case('schedules')<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>@break
                                        @case('attendance')<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>@break
                                        @case('calendar')<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>@break
                                        @case('cashflows')<path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/>@break
                                        @case('trades')<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>@break
                                        @case('kingdom')<path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/>@break
                                        @case('goals')<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="5"/>@break
                                        @case('betta')<path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>@break
                                        @case('lifestyle')<path d="M6.5 6.5 4 4m16 16-2.5-2.5"/><rect x="4" y="9" width="4" height="6" rx="1" transform="rotate(-45 6 12)"/><rect x="16" y="9" width="4" height="6" rx="1" transform="rotate(-45 18 12)"/><path d="m9.5 14.5 5-5"/>@break
                                        @default<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
                                    @endswitch
                                </svg>
                                <span class="rs-sb-hide flex-1 truncate">{{ $item['label'] }}</span>
                                @if ($item['count'] !== null && ($item['count'] > 0 || $hasAlert))
                                    <span class="rs-sb-hide rs-sb-count {{ $hasAlert ? 'is-alert' : '' }}">{{ $item['count'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        @else
            <div>
                <p class="rs-sb-group-label">Control Plane</p>
                <div class="space-y-0.5">
                    @foreach ($serverLinks as $sl)
                        <a href="{{ $sl['url'] }}" onclick="if(window.innerWidth<1024)closeMobileSidebar();"
                           title="{{ $sl['label'] }}"
                           class="rs-sb-item {{ $sl['active'] ? 'is-active' : '' }}">
                            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                @switch($sl['icon'])
                                    @case('grid')<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>@break
                                    @case('server')<rect x="2" y="3" width="20" height="8" rx="2"/><rect x="2" y="13" width="20" height="8" rx="2"/>@break
                                    @case('shield')<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>@break
                                    @case('cog')<circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="9"/>@break
                                    @default<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>
                                @endswitch
                            </svg>
                            <span class="rs-sb-hide flex-1 truncate">{{ $sl['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="rs-sb-hide rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-3">
                <div class="flex items-center justify-between text-[11px]">
                    <span class="font-semibold text-[var(--rs-ink)]">VPS Telemetry</span>
                    <span class="rs-mono text-[var(--rs-ok)]">● Active</span>
                </div>
                <p class="mt-1 text-[11px] leading-relaxed text-[var(--rs-muted)]">Aksi sensitif dilindungi Sudo Mode 15 menit &amp; audit trail.</p>
            </div>
        @endif
    </nav>

    <div class="shrink-0 space-y-2 border-t border-[var(--rs-border)] p-3">
        <button type="button" onclick="openEcoDrawer()" class="rs-sb-item w-full border border-[var(--rs-border)] bg-[var(--rs-surface-2)] text-left">
            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
            <span class="rs-sb-hide flex-1 truncate text-xs font-semibold text-[var(--rs-ink)]">Ekosistem &amp; SSO</span>
            <svg class="rs-sb-hide h-3.5 w-3.5 opacity-60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
        </button>

        <div class="flex items-center justify-between gap-1.5 pt-0.5">
            <div class="rs-sb-hide flex min-w-0 items-center gap-2 px-1">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[var(--rs-surface-3)] text-[10px] font-bold text-[var(--rs-ink)]">RO</span>
                <span class="truncate text-xs font-medium text-[var(--rs-muted)]">Owner</span>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" onclick="window.roisToggleTheme && window.roisToggleTheme()" title="Ganti Tema" aria-label="Ganti tema gelap atau terang"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[var(--rs-muted)] transition hover:bg-[var(--rs-surface-2)] hover:text-[var(--rs-ink)]">
                    <span class="theme-icon-sun" aria-hidden="true"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg></span>
                    <span class="theme-icon-moon" aria-hidden="true"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg></span>
                </button>
                <form method="POST" action="{{ route('logout') }}" class="m-0">@csrf
                    <button type="submit" title="Keluar" aria-label="Keluar dari sesi"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[var(--rs-muted)] transition hover:bg-[var(--rs-danger-soft)] hover:text-[var(--rs-danger)]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </div>
</aside>

<div id="rsEcoBackdrop" class="rs-backdrop" onclick="closeEcoDrawer()"></div>
<aside id="rsEcoDrawer" class="rs-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="rsEcoTitle" aria-hidden="true">
    <div class="flex items-center justify-between border-b border-[var(--rs-border)] px-5 py-4">
        <div>
            <h2 id="rsEcoTitle" class="text-sm font-bold text-[var(--rs-ink)]">Ekosistem ROIS &amp; SSO</h2>
            <p class="text-xs text-[var(--rs-muted)]">Lompat ke aplikasi lain dengan sesi Owner terenkripsi.</p>
        </div>
        <button type="button" onclick="closeEcoDrawer()" aria-label="Tutup panel ekosistem" class="rs-btn-ghost h-8 w-8 p-0">✕</button>
    </div>
    <div class="flex-1 space-y-3 overflow-y-auto p-5">
        <div class="rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-4">
            <div class="flex items-center justify-between"><span class="text-sm font-bold text-[var(--rs-ink)]">RoK Joki (rok-db)</span><span class="rs-pill rs-pill-ok">VPS :80</span></div>
            <p class="mt-1 text-xs text-[var(--rs-muted)]">Stok RSS, FIFO order, pajak 19%, dan bot WhatsApp Fonnte.</p>
            <form method="POST" action="{{ route('sso.launch', 'rok-db') }}" class="mt-3">@csrf
                <button type="submit" data-loading-label="Membuka SSO…" class="rs-btn-primary w-full py-2 text-xs">Buka via 1-Klik Admin SSO</button>
            </form>
        </div>
        <div class="rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-4">
            <div class="flex items-center justify-between"><span class="text-sm font-bold text-[var(--rs-ink)]">email-aja Outreach</span><span class="rs-pill rs-pill-signal">Vercel</span></div>
            <p class="mt-1 text-xs text-[var(--rs-muted)]">Campaign chunked mailer, SMTP pool rotasi, dan pencari perusahaan.</p>
            <div class="mt-3 flex gap-2">
                <form method="POST" action="{{ route('sso.launch', 'email-aja') }}" class="flex-1 m-0">@csrf
                    <button type="submit" data-loading-label="Membuka…" class="rs-btn-primary w-full py-2 text-xs">1-Klik SSO</button>
                </form>
                <a href="https://email-aja.vercel.app" target="_blank" rel="noopener" class="rs-btn-ghost px-3 py-2 text-xs">Web ↗</a>
            </div>
        </div>
        <div class="rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-4">
            <div class="flex items-center justify-between"><span class="text-sm font-bold text-[var(--rs-ink)]">CalcPro</span><span class="rs-pill">Utility</span></div>
            <p class="mt-1 text-xs text-[var(--rs-muted)]">Kalkulator ringan instan dengan riwayat perhitungan.</p>
            <a href="http://31.58.231.46/calc/" target="_blank" rel="noopener" class="rs-btn-ghost mt-3 w-full py-2 text-xs">Buka CalcPro ↗</a>
        </div>
        @if ($icsConfigured !== null)
            <div class="border-t border-[var(--rs-border)] pt-4">
                <p class="mb-2 text-xs font-semibold text-[var(--rs-muted)]">Utilitas Personal</p>
                <form method="POST" action="{{ route('dashboard.sync-ics') }}" class="m-0">@csrf
                    <button type="submit" data-loading-label="Menyinkronkan…" class="rs-btn-ghost w-full py-2 text-xs">Sinkronisasi Kalender ICS / Classroom</button>
                </form>
            </div>
        @endif
    </div>
</aside>

<nav class="rs-mobile-dock" aria-label="Navigasi Cepat Mobile">
    @if (!$isCmdMode)
        <a href="{{ route('dashboard', ['tab' => 'overview']) }}" class="rs-dock-btn {{ $activeTab === 'overview' ? 'is-active' : '' }}"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg><span>Home</span></a>
        <a href="{{ route('dashboard', ['tab' => 'tasks']) }}" class="rs-dock-btn {{ $activeTab === 'tasks' ? 'is-active' : '' }}"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg><span>Tugas</span></a>
        <button type="button" onclick="window.openQuickCapture ? openQuickCapture('task') : location.href='{{ route('dashboard', ['tab' => 'input']) }}'" class="rs-dock-btn" aria-label="Catat Cepat"><span class="flex h-8 w-8 items-center justify-center rounded-full bg-[var(--rs-cta-bg)] text-[var(--rs-cta-ink)]"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></span></button>
        <a href="{{ route('dashboard', ['tab' => 'cashflows']) }}" class="rs-dock-btn {{ $activeTab === 'cashflows' ? 'is-active' : '' }}"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/></svg><span>Kas</span></a>
        <a href="{{ route('command.overview') }}" class="rs-dock-btn"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="8" rx="2"/><rect x="2" y="13" width="20" height="8" rx="2"/></svg><span>Server</span></a>
    @else
        <a href="{{ route('command.overview') }}" class="rs-dock-btn {{ $activeCmdRoute === 'command.overview' ? 'is-active' : '' }}"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg><span>Overview</span></a>
        <a href="{{ route('command.vps') }}" class="rs-dock-btn {{ $activeCmdRoute === 'command.vps' ? 'is-active' : '' }}"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="8" rx="2"/><rect x="2" y="13" width="20" height="8" rx="2"/></svg><span>VPS</span></a>
        <a href="{{ route('command.security') }}" class="rs-dock-btn {{ $activeCmdRoute === 'command.security' ? 'is-active' : '' }}"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg><span>Security</span></a>
        <a href="{{ route('command.ops') }}" class="rs-dock-btn {{ $activeCmdRoute === 'command.ops' ? 'is-active' : '' }}"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="9"/></svg><span>Ops</span></a>
        <a href="{{ route('dashboard') }}" class="rs-dock-btn"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg><span>Personal</span></a>
    @endif
</nav>
