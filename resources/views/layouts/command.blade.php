<!DOCTYPE html>
<html lang="id" class="dark" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Command Center — ROIS-OS')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        (function(){
            try {
                const t = localStorage.getItem('rois_theme') === 'light' ? 'light' : 'dark';
                document.documentElement.dataset.theme = t;
                document.documentElement.classList.toggle('dark', t === 'dark');
            } catch (e) {}
        })();
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261228v2">
    @stack('head-scripts')
</head>
<body class="m-0 p-0">
@php
    $cmdRoute = request()->route()?->getName() ?? '';
@endphp
<div class="rois-shell">
    <div id="roisSidebarBackdrop" onclick="roisCloseMobileSidebar()" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.55);z-index:calc(var(--rois-z-sidebar) - 1);"></div>
    <aside id="roisCmdSidebar" class="rois-sidebar" aria-label="Navigasi Command Center">
        <div class="p-3 border-b border-[var(--rois-border)] flex items-center justify-between gap-2">
            <a href="{{ route('command.overview') }}" class="flex items-center gap-2 no-underline text-[var(--rois-text)] font-bold text-sm">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-white text-xs font-extrabold" style="background:var(--rois-accent);">R</span>
                <span class="rois-hide-collapsed">ROIS<span class="text-[var(--rois-accent-text)]">-OS</span></span>
            </a>
            <button type="button" onclick="roisToggleSidebar()" class="rois-btn rois-btn-sm hidden md:inline-flex" aria-label="Lipat sidebar">⟨⟩</button>
            <button type="button" onclick="roisCloseMobileSidebar()" class="rois-btn rois-btn-sm md:hidden" aria-label="Tutup menu">✕</button>
        </div>

        <div class="p-2.5 rois-hide-collapsed">
            <div class="grid grid-cols-2 p-1 rounded-lg" style="background:var(--rois-surface-2);border:1px solid var(--rois-border);">
                <a href="{{ route('command.overview') }}" class="text-center text-xs font-semibold py-1.5 rounded-md no-underline" style="background:var(--rois-accent-bg);color:var(--rois-accent-text);">Command</a>
                <a href="{{ route('dashboard') }}" class="text-center text-xs font-semibold py-1.5 rounded-md no-underline text-[var(--rois-text-muted)]">Personal</a>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto px-2 py-2 flex flex-col gap-1">
            <div class="px-2 pt-1 pb-1 text-[10px] font-semibold uppercase tracking-wider text-[var(--rois-text-subtle)] rois-hide-collapsed">Control Plane</div>
            <a href="{{ route('command.overview') }}" class="rois-nav-link {{ $cmdRoute === 'command.overview' ? 'is-active' : '' }}"><span>◈</span><span class="rois-hide-collapsed">Overview</span></a>
            <a href="{{ route('command.vps') }}" class="rois-nav-link {{ $cmdRoute === 'command.vps' ? 'is-active' : '' }}"><span>▤</span><span class="rois-hide-collapsed">VPS &amp; Docker</span></a>
            <a href="{{ route('command.security') }}" class="rois-nav-link {{ $cmdRoute === 'command.security' ? 'is-active' : '' }}"><span>⛨</span><span class="rois-hide-collapsed">Security &amp; Auth</span></a>
            <a href="{{ route('command.ops') }}" class="rois-nav-link {{ $cmdRoute === 'command.ops' ? 'is-active' : '' }}"><span>⚙</span><span class="rois-hide-collapsed">Ops &amp; Backups</span></a>

            <div class="px-2 pt-4 pb-1 text-[10px] font-semibold uppercase tracking-wider text-[var(--rois-text-subtle)] rois-hide-collapsed">Ecosystem SSO (1-Klik)</div>
            <form method="POST" action="{{ route('sso.launch', 'rok-db') }}" class="m-0">
                @csrf
                <button type="submit" class="rois-nav-link w-full text-left bg-transparent border-0 cursor-pointer"><span>♛</span><span class="rois-hide-collapsed">rok-db (Admin SSO)</span></button>
            </form>
            <form method="POST" action="{{ route('sso.launch', 'email-aja') }}" class="m-0">
                @csrf
                <button type="submit" class="rois-nav-link w-full text-left bg-transparent border-0 cursor-pointer"><span>✉</span><span class="rois-hide-collapsed">email-aja (SSO)</span></button>
            </form>
            <a href="http://31.58.231.46/calc/" target="_blank" rel="noopener" class="rois-nav-link"><span>#</span><span class="rois-hide-collapsed">CalcPro</span></a>
        </nav>

        <div class="p-2.5 border-t border-[var(--rois-border)]">
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="rois-btn w-full rois-btn-sm">⎋ <span class="rois-hide-collapsed">Keluar</span></button>
            </form>
        </div>
    </aside>

    <div class="rois-main">
        <header class="rois-topbar">
            <div class="flex items-center gap-2 min-w-0">
                <button type="button" onclick="roisOpenMobileSidebar()" class="rois-btn rois-btn-sm md:hidden" aria-label="Menu">☰</button>
                <div class="text-xs text-[var(--rois-text-subtle)] truncate">ROIS-OS / <span class="text-[var(--rois-text)] font-semibold">@yield('page_title', 'Command Center')</span></div>
            </div>
            <div class="flex items-center gap-2">
                <span id="roisLivePill" class="rois-badge rois-badge-warn rois-num">● Connecting…</span>
                <button type="button" onclick="roisOpenPalette()" class="rois-btn rois-btn-sm hidden sm:inline-flex" title="Command Palette">⌘K</button>
                <button type="button" onclick="roisToggleTheme()" class="rois-btn rois-btn-sm" aria-label="Ganti tema">◐</button>
            </div>
        </header>

        <main class="rois-content">
            @yield('content')
        </main>
    </div>
</div>

<nav class="rois-bottom-nav" aria-label="Navigasi Mobile">
    <a href="{{ route('command.overview') }}" class="{{ $cmdRoute === 'command.overview' ? 'is-active' : '' }}"><span>◈</span><span>Overview</span></a>
    <a href="{{ route('command.vps') }}" class="{{ $cmdRoute === 'command.vps' ? 'is-active' : '' }}"><span>▤</span><span>VPS</span></a>
    <a href="{{ route('command.security') }}" class="{{ $cmdRoute === 'command.security' ? 'is-active' : '' }}"><span>⛨</span><span>Security</span></a>
    <a href="{{ route('command.ops') }}" class="{{ $cmdRoute === 'command.ops' ? 'is-active' : '' }}"><span>⚙</span><span>Ops</span></a>
    <a href="{{ route('dashboard') }}"><span>★</span><span>Personal</span></a>
</nav>

{{-- Slide-over Drawer --}}
<div id="roisDrawerBackdrop" class="rois-drawer-backdrop" onclick="roisCloseDrawer()"></div>
<aside id="roisDrawer" class="rois-drawer" aria-hidden="true">
    <div class="p-4 border-b border-[var(--rois-border)] flex items-center justify-between">
        <h3 id="roisDrawerTitle" class="m-0 text-sm font-bold">Detail</h3>
        <button type="button" onclick="roisCloseDrawer()" class="rois-btn rois-btn-sm">✕</button>
    </div>
    <div id="roisDrawerBody" class="p-4 overflow-y-auto flex-1 text-sm"></div>
</aside>

{{-- Sudo Confirmation Modal --}}
<div id="roisSudoModal" class="rois-modal-backdrop" role="dialog" aria-modal="true">
    <div class="rois-modal">
        <h3 class="m-0 text-base font-bold">Konfirmasi Sudo Diperlukan</h3>
        <p class="text-xs text-[var(--rois-text-muted)] mt-1 mb-4">Masukkan password Owner atau kode 2FA TOTP untuk aksi sensitif (berlaku 15 menit).</p>
        <input id="roisSudoInput" type="password" class="rois-input mb-3" placeholder="Password Owner atau 6-digit TOTP" onkeydown="if(event.key==='Enter'){event.preventDefault();roisSubmitSudo();}">
        <div class="flex justify-end gap-2">
            <button type="button" onclick="roisCloseSudo(false)" class="rois-btn">Batal</button>
            <button type="button" onclick="roisSubmitSudo()" class="rois-btn rois-btn-primary">Konfirmasi</button>
        </div>
    </div>
</div>

{{-- Command Palette Modal (Ctrl+K) --}}
<div id="roisPalette" class="rois-modal-backdrop" style="z-index:var(--rois-z-palette);" onclick="if(event.target===this)this.classList.remove('is-open')">
    <div class="rois-modal" style="max-width:500px;padding:12px;">
        <input id="roisPaletteInput" type="text" class="rois-input mb-2" placeholder="Cari halaman atau aksi… (Esc tutup)" oninput="roisFilterPalette(this.value)">
        <div id="roisPaletteList" class="flex flex-col gap-1 max-h-64 overflow-y-auto"></div>
    </div>
</div>

<div id="roisToastStack" class="rois-toast-stack" aria-live="polite"></div>

<script>
const ROIS_CSRF = document.querySelector('meta[name="csrf-token"]').content;
const ROIS_COMMANDS = [
    { label: 'Command Overview', url: '/command' },
    { label: 'VPS & Docker Matrix', url: '/command/vps' },
    { label: 'Security Radar & Auth Audit', url: '/command/security' },
    { label: 'Ops, Incidents & Backups', url: '/command/ops' },
    { label: 'Personal OS Dashboard', url: '/dashboard' },
    { label: 'Akademik & Tugas', url: '/academic' },
    { label: 'Finance & Cashflow', url: '/finance' },
    { label: 'Life & Cupang', url: '/life' },
    { label: 'AI Coach & Goals', url: '/ai-coach' },
];

function roisToggleTheme() {
    const cur = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
    document.documentElement.dataset.theme = cur;
    document.documentElement.classList.toggle('dark', cur === 'dark');
    try { localStorage.setItem('rois_theme', cur); } catch (e) {}
}
function roisOpenMobileSidebar(){document.getElementById("roisCmdSidebar").classList.add("is-mobile-open");document.getElementById("roisSidebarBackdrop").style.display="block";}
function roisCloseMobileSidebar(){document.getElementById("roisCmdSidebar").classList.remove("is-mobile-open");document.getElementById("roisSidebarBackdrop").style.display="none";}
function roisToggleSidebar() {
    const el = document.getElementById('roisCmdSidebar');
    el.classList.toggle('is-collapsed');
    try { localStorage.setItem('rois_cmd_sidebar', el.classList.contains('is-collapsed') ? '1' : '0'); } catch (e) {}
}
try { if (localStorage.getItem('rois_cmd_sidebar') === '1') document.getElementById('roisCmdSidebar').classList.add('is-collapsed'); } catch (e) {}

function roisToast(msg, type = 'info') {
    const el = document.createElement('div');
    el.className = 'rois-toast';
    if (type === 'ok') el.style.borderColor = 'var(--rois-ok-border)';
    if (type === 'err') el.style.borderColor = 'var(--rois-danger-border)';
    el.textContent = msg;
    document.getElementById('roisToastStack').appendChild(el);
    setTimeout(() => el.remove(), 4200);
}

function roisOpenDrawer(title, html) {
    document.getElementById('roisDrawerTitle').textContent = title;
    document.getElementById('roisDrawerBody').innerHTML = html;
    document.getElementById('roisDrawerBackdrop').style.display = 'block';
    document.getElementById('roisDrawer').classList.add('is-open');
}
function roisCloseDrawer() {
    document.getElementById('roisDrawerBackdrop').style.display = 'none';
    document.getElementById('roisDrawer').classList.remove('is-open');
}

let _sudoResolve = null;
function roisAskSudo() {
    return new Promise((resolve) => {
        _sudoResolve = resolve;
        document.getElementById('roisSudoInput').value = '';
        document.getElementById('roisSudoModal').classList.add('is-open');
        setTimeout(() => document.getElementById('roisSudoInput').focus(), 50);
    });
}
function roisCloseSudo(ok) {
    document.getElementById('roisSudoModal').classList.remove('is-open');
    if (_sudoResolve) { _sudoResolve(ok); _sudoResolve = null; }
}
async function roisSubmitSudo() {
    const val = document.getElementById('roisSudoInput').value.trim();
    const isCode = /^\d{6}$/.test(val);
    const body = isCode ? { code: val } : { password: val };
    const r = await fetch('/security/sudo-confirm', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': ROIS_CSRF },
        body: JSON.stringify(body),
    });
    if (r.ok) { roisToast('Sudo aktif 15 menit', 'ok'); roisCloseSudo(true); }
    else { roisToast('Password/kode salah', 'err'); }
}

async function roisFetch(url, opts = {}, retried = false) {
    const headers = Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': ROIS_CSRF }, opts.headers || {});
    if (opts.body && typeof opts.body === 'object') {
        headers['Content-Type'] = 'application/json';
        opts = Object.assign({}, opts, { body: JSON.stringify(opts.body) });
    }
    const resp = await fetch(url, Object.assign({}, opts, { headers }));
    if (resp.status === 423 && !retried) {
        const ok = await roisAskSudo();
        if (ok) return roisFetch(url, opts, true);
    }
    return resp;
}

function roisOpenPalette() {
    document.getElementById('roisPalette').classList.add('is-open');
    const inp = document.getElementById('roisPaletteInput');
    inp.value = ''; roisFilterPalette(''); setTimeout(() => inp.focus(), 40);
}
function roisFilterPalette(q) {
    const lq = q.toLowerCase();
    const items = ROIS_COMMANDS.filter(c => c.label.toLowerCase().includes(lq));
    document.getElementById('roisPaletteList').innerHTML = items.map(c =>
        `<a href="${c.url}" class="rois-nav-link">${c.label}</a>`
    ).join('') || '<div class="p-3 text-xs text-[var(--rois-text-muted)]">Tidak ditemukan</div>';
}
document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); roisOpenPalette(); }
    if (e.key === 'Escape') { document.getElementById('roisPalette').classList.remove('is-open'); roisCloseDrawer(); roisCloseSudo(false); roisCloseMobileSidebar(); }
});

// Visibility-Aware SSE Engine with exponential backoff (1s -> 2s -> 5s -> 15s)
window.roisStream = (function(){
    const subs = new Set();
    let es = null, retryIdx = 0, timer = null;
    const delays = [1000, 2000, 5000, 15000];
    const pill = () => document.getElementById('roisLivePill');
    function setPill(cls, txt) {
        const p = pill(); if (!p) return;
        p.className = 'rois-badge rois-num ' + cls;
        p.textContent = txt;
    }
    function connect() {
        if (document.visibilityState === 'hidden' || es) return;
        es = new EventSource('/command/stream/live');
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
