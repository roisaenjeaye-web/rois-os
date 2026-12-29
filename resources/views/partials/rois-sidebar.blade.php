@php
    $activeTab = $activeTab ?? null;
    $activeCmdRoute = $activeCmdRoute ?? (request()->route()?->getName() ?? '');
    $isCmdMode = str_starts_with((string) $activeCmdRoute, 'command.');
    $icsConfigured = $icsConfigured ?? null;
    $personalGroups = [
        ['title' => 'Utama', 'items' => [
            ['key' => 'overview', 'label' => 'Overview', 'count' => null, 'is_input' => false],
            ['key' => 'input', 'label' => 'Input Data', 'count' => null, 'is_input' => true],
        ]],
        ['title' => 'Kuliah & Jadwal', 'items' => [
            ['key' => 'tasks', 'label' => 'Tugas', 'count' => $todayStats['pending_tasks'] ?? null, 'alert' => ($todayStats['urgent_tasks'] ?? 0) > 0],
            ['key' => 'schedules', 'label' => 'Jadwal Kuliah', 'count' => $todayStats['active_schedules'] ?? null],
            ['key' => 'attendance', 'label' => 'Absensi 15', 'count' => $attendanceCourseCount ?? null],
            ['key' => 'calendar', 'label' => 'Kalender', 'count' => isset($todayStats) ? ($todayStats['pending_tasks'] + $todayStats['classes_today'] + $todayStats['betta_due_today']) : null],
        ]],
        ['title' => 'Keuangan & Bisnis', 'items' => [
            ['key' => 'cashflows', 'label' => 'Cashflow', 'count' => $cashflowSummary['total_count'] ?? null, 'alert' => ($budgetUsage['daily']['level'] ?? '') === 'exceeded'],
            ['key' => 'trades', 'label' => 'Trading', 'count' => $tradeSummary['total_count'] ?? null],
            ['key' => 'kingdom', 'label' => 'Kingdom Jockey', 'count' => $kingdomSummary['open_count'] ?? null],
        ]],
        ['title' => 'Personal & Brain', 'items' => [
            ['key' => 'goals', 'label' => 'Goals & AI', 'count' => $goalsSummary['active_count'] ?? null],
            ['key' => 'betta', 'label' => 'Cupang', 'count' => $todayStats['betta_due_today'] ?? null, 'alert' => ($todayStats['betta_due_today'] ?? 0) > 0],
            ['key' => 'lifestyle', 'label' => 'Workout & Game', 'count' => isset($lifestyleSummary) ? ($lifestyleSummary['week']['workout_sessions'] + $lifestyleSummary['week']['gaming_sessions']) : null],
            ['key' => 'notes', 'label' => 'Catatan', 'count' => $notesCount ?? null],
        ]],
    ];
    $serverLinks = [
        ['label' => 'Command Overview', 'url' => route('command.overview'), 'active' => $activeCmdRoute === 'command.overview', 'icon' => 'grid'],
        ['label' => 'VPS & Docker', 'url' => route('command.vps'), 'active' => $activeCmdRoute === 'command.vps', 'icon' => 'server'],
        ['label' => 'Security & 2FA', 'url' => route('command.security'), 'active' => $activeCmdRoute === 'command.security', 'icon' => 'shield'],
        ['label' => 'Ops & Backups', 'url' => route('command.ops'), 'active' => $activeCmdRoute === 'command.ops', 'icon' => 'cog'],
        ['label' => 'Rois General', 'sso_next' => '/general', 'url' => 'http://31.58.231.46/general', 'active' => false, 'icon' => 'activity'],
        ['label' => 'Eco Hub', 'sso_next' => '/eco', 'url' => 'http://31.58.231.46/eco', 'active' => false, 'icon' => 'layers'],
        ['label' => 'Operations V3', 'sso_next' => '/operations', 'url' => 'http://31.58.231.46/operations', 'active' => false, 'icon' => 'sliders'],
        ['label' => 'Developer Portal', 'sso_next' => '/developer', 'url' => 'http://31.58.231.46/developer', 'active' => false, 'icon' => 'code'],
    ];
@endphp
<div id="sidebarBackdrop" class="nv-sidebar-backdrop lg:hidden" onclick="closeMobileSidebar()" aria-hidden="true"></div>
<aside id="appSidebar" class="nv-sidebar" aria-label="Navigasi Utama rois-os">
    <div class="flex h-16 shrink-0 items-center gap-2.5 border-b border-nova-border px-3.5">
        <button type="button" onclick="toggleSidebarCollapse()" title="Lipat / Buka Sidebar" aria-label="Lipat atau Buka Sidebar" class="hidden lg:inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-nova-border bg-nova-bg3 text-nova-text2 transition hover:border-nova-sky/40 hover:text-nova-text">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
        </button>
        <button type="button" onclick="closeMobileSidebar()" aria-label="Tutup Menu" class="inline-flex lg:hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-nova-border bg-nova-bg3 text-nova-text2">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
        <a href="{{ route('dashboard') }}" class="nv-sidebar-label flex min-w-0 items-center gap-2 font-display text-base font-extrabold tracking-tight text-nova-text no-underline">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-nova-sky text-xs font-extrabold text-white">R</span>
            <span class="truncate">rois<span class="text-nova-sky2">-os</span></span>
        </a>
    </div>
    <nav class="no-scrollbar flex-1 space-y-5 overflow-y-auto px-3 py-4" aria-label="Sidebar Modules">
        @foreach ($personalGroups as $group)
            <div>
                <p class="nv-group-title mb-2 px-3 text-[10px] font-bold uppercase tracking-widest text-nova-text3">{{ $group['title'] }}</p>
                <div class="space-y-1">
                    @foreach ($group['items'] as $item)
                        @php $isActive = !$isCmdMode && ($activeTab === $item['key']); $isInputCta = !empty($item['is_input']); $hasAlert = !empty($item['alert']); @endphp
                        <a href="{{ route('dashboard', ['tab' => $item['key']]) }}" onclick="if(window.innerWidth<1024)closeMobileSidebar();" class="nv-nav-item {{ $isActive ? 'active' : '' }} {{ $isInputCta ? 'is-input-cta' : '' }}">
                            <svg class="nv-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                @switch($item['key'])
                                    @case('overview')<rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/>@break
                                    @case('input')<rect x="3" y="3" width="18" height="18" rx="4"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/>@break
                                    @case('tasks')<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>@break
                                    @case('schedules')<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>@break
                                    @case('attendance')<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>@break
                                    @case('calendar')<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>@break
                                    @case('cashflows')<path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/>@break
                                    @case('trades')<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>@break
                                    @case('kingdom')<path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/>@break
                                    @case('goals')<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>@break
                                    @case('betta')<path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>@break
                                    @case('lifestyle')<path d="M14.4 14.4 9.6 9.6"/><path d="M6.5 6.5 4 4m16 16-2.5-2.5"/><rect x="4" y="9" width="4" height="6" rx="1" transform="rotate(-45 6 12)"/><rect x="16" y="9" width="4" height="6" rx="1" transform="rotate(-45 18 12)"/>@break
                                    @default<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
                                @endswitch
                            </svg>
                            <span class="nv-sidebar-label flex-1 truncate">{{ $item['label'] }}</span>
                            @if ($isInputCta)
                                <span class="nv-sidebar-badge rounded-md bg-nova-sky/15 px-1.5 py-0.5 text-[10px] font-bold text-nova-sky2">Form</span>
                            @elseif ($item['count'] !== null)
                                <span class="nv-sidebar-badge rounded-full px-1.5 py-0.5 font-mono text-[10px] font-semibold {{ $hasAlert ? 'bg-nova-red/15 text-nova-red' : 'bg-nova-bg3 text-nova-text3' }}">{{ $item['count'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
        <div>
            <p class="nv-group-title mb-2 px-3 text-[10px] font-bold uppercase tracking-widest text-nova-text3">Server &amp; Monitoring</p>
            <div class="space-y-1">
                @foreach ($serverLinks as $sl)
                    @if(!empty($sl['sso_next']))
                    <form method="POST" action="{{ route('sso.launch', 'rok-db') }}" class="m-0">@csrf<input type="hidden" name="next" value="{{ $sl['sso_next'] }}"><button type="submit" class="nv-nav-item w-full text-left bg-transparent border-0 cursor-pointer">
                    @else
                    <a href="{{ $sl['url'] }}" class="nv-nav-item {{ $sl['active'] ? 'active' : '' }}">
                    @endif
                        <svg class="nv-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            @switch($sl['icon'])
                                @case('grid')<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>@break
                                @case('server')<rect x="2" y="3" width="20" height="8" rx="2"/><rect x="2" y="13" width="20" height="8" rx="2"/>@break
                                @case('shield')<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>@break
                                @case('cog')<circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="9"/>@break
                                @case('activity')<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>@break
                                @case('layers')<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>@break
                                @case('sliders')<line x1="4" y1="21" x2="4" y2="14"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="20" y1="21" x2="20" y2="16"/>@break
                                @default<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>
                            @endswitch
                        </svg>
                        <span class="nv-sidebar-label flex-1 truncate">{{ $sl['label'] }}</span>
                    @if(!empty($sl['sso_next']))</button></form>@else</a>@endif
                @endforeach
            </div>
        </div>
        <div>
            <p class="nv-group-title mb-2 px-3 text-[10px] font-bold uppercase tracking-widest text-nova-text3">Ekosistem Terpisah</p>
            <div class="space-y-1">
                <form method="POST" action="{{ route('sso.launch', 'rok-db') }}" class="m-0">@csrf
                    <button type="submit" class="nv-nav-item w-full text-left bg-transparent border-0 cursor-pointer">
                        <svg class="nv-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                        <span class="nv-sidebar-label flex-1 truncate">RoK Joki (SSO)</span>
                    </button>
                </form>
                <form method="POST" action="{{ route('sso.launch', 'email-aja') }}" class="m-0">@csrf
                    <button type="submit" class="nv-nav-item w-full text-left bg-transparent border-0 cursor-pointer">
                        <svg class="nv-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        <span class="nv-sidebar-label flex-1 truncate">email-aja (SSO)</span>
                    </button>
                </form>
                <a href="https://email-aja.vercel.app" target="_blank" rel="noopener" class="nv-nav-item">
                    <svg class="nv-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    <span class="nv-sidebar-label flex-1 truncate">email-aja Web ↗</span>
                </a>
                <a href="http://31.58.231.46/calc/" class="nv-nav-item">
                    <svg class="nv-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/></svg>
                    <span class="nv-sidebar-label flex-1 truncate">CalcPro</span>
                </a>
            </div>
        </div>
    </nav>
    <div class="shrink-0 border-t border-nova-border p-3">
        <div class="flex flex-col gap-1.5">
            @if ($icsConfigured !== null)
                <form method="POST" action="{{ route('dashboard.sync-ics') }}" class="m-0">@csrf
                    <button type="submit" class="nv-btn-ghost flex w-full items-center gap-2.5 px-2.5 py-2 text-xs font-medium">
                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                        <span class="nv-sidebar-label truncate">Sync Kalender</span>
                    </button>
                </form>
            @endif
            <button type="button" onclick="window.roisToggleTheme && window.roisToggleTheme()" class="nv-btn-ghost flex w-full items-center gap-2.5 px-2.5 py-2 text-xs font-medium">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 0 0 18z" fill="currentColor"/></svg>
                <span class="nv-sidebar-label truncate">Ganti Tema</span>
            </button>
            <form method="POST" action="{{ route('logout') }}" class="m-0">@csrf
                <button type="submit" class="flex w-full items-center gap-2.5 rounded-xl border border-nova-red/30 bg-nova-red/10 px-2.5 py-2 text-xs font-semibold text-nova-red transition hover:bg-nova-red/20">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <span class="nv-sidebar-label truncate">Keluar</span>
                </button>
            </form>
        </div>
    </div>
</aside>
<script>(function(){try{var n=document.querySelector('#appSidebar nav');if(!n)return;var k='rois_sb_scroll_web2',y=sessionStorage.getItem(k);if(y!==null){n.scrollTop=parseInt(y,10)||0;}else{var a=n.querySelector('.active');if(a&&a.scrollIntoView)a.scrollIntoView({block:'center'});}n.addEventListener('scroll',function(){try{sessionStorage.setItem(k,String(n.scrollTop));}catch(e){}},{passive:true});n.addEventListener('click',function(){try{sessionStorage.setItem(k,String(n.scrollTop));}catch(e){}},true);}catch(e){}})();</script>
