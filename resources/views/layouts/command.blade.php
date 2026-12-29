<!DOCTYPE html>
<html lang="id" class="dark" data-theme="dark" data-app="rois-os">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Command Center — rois-os')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        (function(){
            try {
                const t = localStorage.getItem('rois_theme') === 'light' ? 'light' : 'dark';
                document.documentElement.dataset.theme = t;
                document.documentElement.classList.toggle('dark', t === 'dark');
                if (localStorage.getItem('rois_sidebar_collapsed') === '1') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261229v3">
    <link rel="stylesheet" href="/shared/rois-shell.css?v=20261229v4">
    <link rel="stylesheet" href="/shared/rois-mobile.css?v=20261229m2">
    @stack('head-scripts')
</head>
<body class="rois-shell-body" data-app="rois-os">
@php
    $cmdRoute = request()->route()?->getName() ?? '';
@endphp

<div class="rs-mobile-trigger">
    <button type="button" class="rs-toggle-btn" onclick="roisToggleSidebar()" aria-label="Buka Sidebar">☰</button>
    <span class="rs-mobile-title">@yield('page_title', 'Command Center')</span>
</div>

<div id="rsBackdrop" class="rs-backdrop" onclick="roisCloseMobileSidebar()"></div>

<aside id="rsSidebar" class="rs-sidebar" aria-label="Navigasi Utama rois-os">
    <div class="rs-sb-head">
        <button type="button" class="rs-toggle-btn" onclick="roisToggleSidebar()" aria-label="Lipat atau Buka Sidebar">◧</button>
        <a href="{{ route('dashboard') }}" class="rs-brand">
            <span class="rs-brand-dot">R</span>
            <span class="rs-hide-collapsed">rois<span class="accent">-os</span></span>
        </a>
    </div>

    <nav class="rs-sb-nav" aria-label="Menu rois-os">
        <div class="rs-group-label rs-hide-collapsed">Server &amp; Monitoring</div>
        <a href="{{ route('command.overview') }}" class="rs-link {{ $cmdRoute === 'command.overview' ? 'is-active' : '' }}"><span>◈</span><span class="rs-hide-collapsed">Command Overview</span></a>
        <a href="{{ route('command.vps') }}" class="rs-link {{ $cmdRoute === 'command.vps' ? 'is-active' : '' }}"><span>▤</span><span class="rs-hide-collapsed">VPS &amp; Docker</span></a>
        <a href="{{ route('command.security') }}" class="rs-link {{ $cmdRoute === 'command.security' ? 'is-active' : '' }}"><span>⛨</span><span class="rs-hide-collapsed">Security &amp; 2FA</span></a>
        <a href="{{ route('command.ops') }}" class="rs-link {{ $cmdRoute === 'command.ops' ? 'is-active' : '' }}"><span>⚙</span><span class="rs-hide-collapsed">Ops &amp; Backups</span></a>

        <div class="rs-group-label rs-hide-collapsed">Personal OS</div>
        <a href="{{ route('dashboard') }}" class="rs-link"><span>⌂</span><span class="rs-hide-collapsed">Overview Harian</span></a>
        <a href="{{ route('dashboard', ['tab' => 'tasks']) }}" class="rs-link"><span>✓</span><span class="rs-hide-collapsed">Tugas &amp; Kuliah</span></a>
        <a href="{{ route('dashboard', ['tab' => 'cashflows']) }}" class="rs-link"><span>Rp</span><span class="rs-hide-collapsed">Cashflow &amp; Trading</span></a>
        <a href="{{ route('dashboard', ['tab' => 'calendar']) }}" class="rs-link"><span>◷</span><span class="rs-hide-collapsed">Kalender &amp; Classroom</span></a>
        <a href="{{ route('dashboard', ['tab' => 'goals']) }}" class="rs-link"><span>◎</span><span class="rs-hide-collapsed">Goals &amp; AI Coach</span></a>

        <div class="rs-group-label rs-hide-collapsed">Alat Terpisah (Admin)</div>
        <form method="POST" action="{{ route('sso.launch', 'rok-db') }}" class="m-0">
            @csrf
            <button type="submit" class="rs-link"><span>♛</span><span class="rs-hide-collapsed">RoK Joki (SSO)</span></button>
        </form>
        <a href="http://31.58.231.46/calc/" class="rs-link"><span>#</span><span class="rs-hide-collapsed">CalcPro</span></a>
    </nav>

    <div class="rs-sb-foot">
        <button type="button" class="rs-foot-btn" onclick="window.roisOpenCmdPalette && window.roisOpenCmdPalette()"><span>⌕</span><span class="rs-hide-collapsed">Cari Cepat (Ctrl+K)</span></button>
        <button type="button" class="rs-foot-btn" onclick="roisToggleTheme()"><span>◐</span><span class="rs-hide-collapsed">Ganti Tema</span></button>
        <form method="POST" action="{{ route('logout') }}" class="m-0">
            @csrf
            <button type="submit" class="rs-foot-btn is-danger"><span>⎋</span><span class="rs-hide-collapsed">Keluar</span></button>
        </form>
    </div>
</aside>

<main class="rois-shell-main">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 mb-5 border-b border-[var(--rs-border)]">
        <div class="text-xs text-[var(--rs-text-subtle)]">rois-os / <span class="text-[var(--rs-text)] font-bold text-sm">@yield('page_title', 'Command Center')</span></div>
        <span id="roisLivePill" class="rois-badge rois-badge-warn rois-num">● Connecting…</span>
    </div>
    @yield('content')
</main>

{{-- Slide-over Drawer --}}
<div id="roisDrawerBackdrop" class="rois-drawer-backdrop" onclick="roisCloseDrawer()"></div>
<aside id="roisDrawer" class="rois-drawer" aria-hidden="true">
    <div class="p-4 border-b border-[var(--rois-border)] flex items-center justify-between">
        <h3 id="roisDrawerTitle" class="m-0 text-sm font-bold">Detail</h3>
        <button type="button" onclick="roisCloseDrawer()" class="rois-btn rois-btn-sm">✕</button>
    </div>
    <div id="roisDrawerBody" class="p-4 flex-1 overflow-y-auto text-sm"></div>
</aside>

{{-- Sudo Confirmation Modal --}}
<div id="roisSudoModal" class="rois-modal-backdrop" role="dialog" aria-modal="true" aria-label="Konfirmasi Sudo">
    <div class="rois-modal p-5">
        <h3 class="m-0 text-base font-bold">Konfirmasi Keamanan (Sudo Mode)</h3>
        <p class="mt-1 mb-3 text-xs text-[var(--rois-text-muted)]">Masukkan password owner untuk membuka izin aksi sensitif selama 15 menit.</p>
        <input id="roisSudoPassword" type="password" class="rois-input" placeholder="Password owner" autocomplete="current-password">
        <div id="roisSudoErr" class="text-xs mt-2 hidden" style="color:var(--rois-danger-text);"></div>
        <div class="flex justify-end gap-2 mt-4">
            <button type="button" class="rois-btn" onclick="roisCloseSudo()">Batal</button>
            <button type="button" class="rois-btn rois-btn-primary" onclick="roisSubmitSudo()">Konfirmasi</button>
        </div>
    </div>
</div>

<x-rois.command-palette app="rois-os" />
<div id="roisToast" class="rois-toast"></div>

<script src="/shared/rois-shell.js?v=20261229m1"></script>
<script>
const ROIS_CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
function roisOpenDrawer(title, html) {
    document.getElementById('roisDrawerTitle').textContent = title;
    document.getElementById('roisDrawerBody').innerHTML = html;
    document.getElementById('roisDrawerBackdrop').classList.add('is-open');
    document.getElementById('roisDrawer').classList.add('is-open');
}
function roisCloseDrawer() {
    document.getElementById('roisDrawerBackdrop').classList.remove('is-open');
    document.getElementById('roisDrawer').classList.remove('is-open');
}
function roisToast(msg, ok = true) {
    const el = document.getElementById('roisToast');
    el.textContent = msg;
    el.style.borderColor = ok ? 'var(--rois-ok-border)' : 'var(--rois-danger-border)';
    el.classList.add('is-open');
    setTimeout(() => el.classList.remove('is-open'), 3200);
}
let _sudoResolve = null;
function roisRequireSudo() {
    return new Promise((resolve) => {
        _sudoResolve = resolve;
        document.getElementById('roisSudoErr').classList.add('hidden');
        document.getElementById('roisSudoPassword').value = '';
        document.getElementById('roisSudoModal').classList.add('is-open');
        setTimeout(() => document.getElementById('roisSudoPassword').focus(), 50);
    });
}
function roisCloseSudo() {
    document.getElementById('roisSudoModal').classList.remove('is-open');
    if (_sudoResolve) { _sudoResolve(false); _sudoResolve = null; }
}
async function roisSubmitSudo() {
    const pw = document.getElementById('roisSudoPassword').value;
    const err = document.getElementById('roisSudoErr');
    const res = await fetch('{{ route("security.sudo.confirm") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': ROIS_CSRF, 'Accept': 'application/json' },
        body: JSON.stringify({ password: pw }),
    });
    const d = await res.json().catch(() => ({}));
    if (!res.ok || !d.ok) {
        err.textContent = d.message || 'Password tidak valid.';
        err.classList.remove('hidden');
        return;
    }
    document.getElementById('roisSudoModal').classList.remove('is-open');
    if (_sudoResolve) { _sudoResolve(true); _sudoResolve = null; }
}
async function roisApiPost(url, payload = {}) {
    let res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': ROIS_CSRF, 'Accept': 'application/json' },
        body: JSON.stringify(payload),
    });
    let data = await res.json().catch(() => ({}));
    if (res.status === 423 && data.code === 'SUDO_REQUIRED') {
        const ok = await roisRequireSudo();
        if (!ok) return { ok: false, status: 423, data };
        res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': ROIS_CSRF, 'Accept': 'application/json' },
            body: JSON.stringify(payload),
        });
        data = await res.json().catch(() => ({}));
    }
    return { ok: res.ok && data.ok !== false, status: res.status, data };
}
window.roisOpenPalette = () => window.roisOpenCmdPalette && window.roisOpenCmdPalette();

// Shared SSE Live Stream Client
window.roisStream = (function () {
    const subs = new Set();
    let es = null, retryIdx = 0, timer = null;
    const delays = [1000, 2000, 5000, 15000, 30000];
    const pill = document.getElementById('roisLivePill');
    function setPill(cls, txt) {
        if (!pill) return;
        pill.className = 'rois-badge rois-num ' + cls;
        pill.textContent = txt;
    }
    function connect() {
        if (es || document.visibilityState === 'hidden') return;
        try { es = new EventSource('/command/stream/live'); } catch (e) { return; }
        es.onopen = () => { retryIdx = 0; setPill('rois-badge-ok', '● Live'); };
        es.onmessage = (ev) => {
            try {
                const d = JSON.parse(ev.data);
                subs.forEach(fn => fn(d));
                setPill('rois-badge-ok', `● Live ${Math.round(d.cpu?.total_pct ?? 0)}%`);
            } catch (e) {}
        };
        es.onerror = () => {
            disconnect();
            if (document.visibilityState === 'hidden') return;
            const wait = delays[Math.min(retryIdx++, delays.length - 1)];
            setPill('rois-badge-warn', '● Reconnecting…');
            timer = setTimeout(connect, wait);
        };
    }
    function disconnect() {
        if (timer) { clearTimeout(timer); timer = null; }
        if (es) { es.close(); es = null; }
    }
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') { disconnect(); setPill('rois-badge-info', '● Paused'); }
        else { connect(); }
    });
    if (document.visibilityState !== 'hidden') connect();
    return { subscribe: (fn) => subs.add(fn), connect, disconnect };
})();
</script>
@stack('scripts')
</body>
</html>
