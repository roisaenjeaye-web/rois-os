@extends('layouts.app')

@section('title', trim(View::yieldContent('title', 'Command Center — rois-os')))

@section('content')
@stack('head-scripts')
<div class="relative z-10 flex min-h-screen">
    @include('partials.rois-sidebar', ['activeCmdRoute' => request()->route()?->getName() ?? 'command.overview'])

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="rs-topbar">
            <div class="mx-auto flex h-full max-w-[1280px] items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" id="mobileMenuToggle" onclick="toggleMobileSidebar()" aria-label="Buka menu navigasi" aria-expanded="false"
                            class="flex h-9 w-9 shrink-0 flex-col items-center justify-center gap-[4px] rounded-lg border border-[var(--rs-border-strong)] bg-[var(--rs-surface-1)] text-[var(--rs-muted)] lg:hidden">
                        <span class="nv-burger-line nv-burger-top"></span><span class="nv-burger-line nv-burger-mid"></span><span class="nv-burger-line nv-burger-bot"></span>
                    </button>
                    <div class="flex min-w-0 items-center gap-2 text-sm">
                        <span class="hidden whitespace-nowrap text-[var(--rs-subtle)] sm:inline xl:hidden">Command</span>
                        <span class="hidden text-[var(--rs-subtle)] sm:inline xl:hidden">/</span>
                        <h1 class="m-0 truncate text-sm font-bold text-[var(--rs-ink)] sm:text-base">@yield('page_title', 'Overview')</h1>
                    </div>
                </div>

                @php $curCmd = request()->route()?->getName() ?? ''; @endphp
                <nav class="rt-pill-nav hidden xl:inline-flex" aria-label="Navigasi Cepat Command">
                    <a href="{{ route('command.overview') }}" class="rt-pill-link {{ $curCmd === 'command.overview' ? 'is-active' : '' }}">Overview</a>
                    <a href="{{ route('command.vps') }}" class="rt-pill-link {{ $curCmd === 'command.vps' ? 'is-active' : '' }}">VPS &amp; Docker</a>
                    <a href="{{ route('command.security') }}" class="rt-pill-link {{ $curCmd === 'command.security' ? 'is-active' : '' }}">Security</a>
                    <a href="{{ route('command.ops') }}" class="rt-pill-link {{ $curCmd === 'command.ops' ? 'is-active' : '' }}">Ops &amp; DR</a>
                    <a href="{{ route('command.developer') }}" class="rt-pill-link {{ $curCmd === 'command.developer' ? 'is-active' : '' }}">API Docs</a>
                </nav>

                <div class="flex shrink-0 items-center gap-2">
                    <button type="button" onclick="window.roisToggleTheme && window.roisToggleTheme()" title="Ganti Tema Gelap / Terang" aria-label="Ganti Tema"
                            class="rs-btn-ghost h-8 w-8 rounded-full p-0 inline-flex items-center justify-center">
                        <svg class="theme-icon-sun h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/></svg>
                        <svg class="theme-icon-moon h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/></svg>
                    </button>
                    <span id="roisLivePill" class="rs-pill rs-pill-warn rs-mono">● Connecting…</span>
                    <button type="button" onclick="window.roisOpenCmdPalette && window.roisOpenCmdPalette()"
                            class="rs-btn-ghost hidden items-center gap-2 px-3 py-1.5 text-xs sm:inline-flex">
                        <svg class="h-3.5 w-3.5 text-[var(--rs-subtle)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <span class="text-[var(--rs-muted)]">Cari…</span>
                        <kbd class="rs-mono rounded border border-[var(--rs-border-strong)] bg-[var(--rs-surface-2)] px-1.5 py-0.5 text-[10px] text-[var(--rs-subtle)]">Ctrl K</kbd>
                    </button>
                    <span class="hidden sm:inline-flex">@yield('cmd_primary_cta')</span>
                </div>
            </div>
        </header>

        <main id="rois-main-content" class="rois-cmd-scope mx-auto w-full max-w-[1280px] flex-1 px-4 pb-24 pt-6 sm:px-6 lg:pb-12 lg:px-8">
            @yield('cmd_content')
        </main>
    </div>
</div>

<div id="roisDrawerBackdrop" class="rois-drawer-backdrop" onclick="roisCloseDrawer()"></div>
<aside id="roisDrawer" class="rois-drawer" role="dialog" aria-modal="true" aria-labelledby="roisDrawerTitle" aria-hidden="true">
    <div class="flex items-center justify-between border-b border-[var(--rs-border)] px-5 py-4">
        <h3 id="roisDrawerTitle" class="m-0 text-sm font-bold text-[var(--rs-ink)]">Detail</h3>
        <button type="button" onclick="roisCloseDrawer()" aria-label="Tutup panel" class="rs-btn-ghost h-8 w-8 p-0">✕</button>
    </div>
    <div id="roisDrawerBody" class="flex-1 overflow-y-auto p-5 text-sm"></div>
</aside>

<div id="roisSudoModal" class="rois-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="roisSudoHeading">
    <div class="rois-modal p-6">
        <h3 id="roisSudoHeading" class="m-0 text-base font-bold text-[var(--rs-ink)]">Konfirmasi Keamanan (Sudo Mode)</h3>
        <p class="mt-1.5 mb-4 text-xs leading-relaxed text-[var(--rs-muted)]">Masukkan password owner untuk membuka izin aksi sensitif selama 15 menit.</p>
        <input id="roisSudoPassword" type="password" class="rs-input" placeholder="Password owner" autocomplete="current-password">
        <div id="roisSudoErr" role="alert" class="mt-2 hidden text-xs text-[var(--rs-danger)]"></div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" class="rs-btn-ghost px-3.5 py-2 text-xs" onclick="roisCloseSudo()">Batal</button>
            <button type="button" id="roisSudoBtn" class="rs-btn-primary px-4 py-2 text-xs" onclick="roisSubmitSudo()">Konfirmasi</button>
        </div>
    </div>
</div>

<div id="roisToast" role="status" aria-live="polite" class="rois-toast"></div>

<script>
const ROIS_CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

function roisOpenDrawer(t, h) {
    document.getElementById('roisDrawerTitle').textContent = t;
    document.getElementById('roisDrawerBody').innerHTML = h;
    document.getElementById('roisDrawerBackdrop').classList.add('is-open');
    const dr = document.getElementById('roisDrawer');
    dr.classList.add('is-open');
    dr.setAttribute('aria-hidden', 'false');
    window.RoisDialog && window.RoisDialog.open(dr, roisCloseDrawer);
}
function roisCloseDrawer() {
    document.getElementById('roisDrawerBackdrop').classList.remove('is-open');
    const dr = document.getElementById('roisDrawer');
    dr.classList.remove('is-open');
    dr.setAttribute('aria-hidden', 'true');
    window.RoisDialog && window.RoisDialog.close(dr);
}
function roisToast(m, type = true) {
    const ok = type === true || type === 'ok' || type === 'success';
    const e = document.getElementById('roisToast');
    e.textContent = m;
    e.style.borderColor = ok ? 'var(--rs-ok-border)' : 'var(--rs-danger-border)';
    e.classList.add('is-open');
    clearTimeout(e._tm);
    e._tm = setTimeout(() => e.classList.remove('is-open'), 3400);
}

let _sudoResolve = null;
function roisRequireSudo() {
    return new Promise((r) => {
        _sudoResolve = r;
        document.getElementById('roisSudoErr').classList.add('hidden');
        document.getElementById('roisSudoPassword').value = '';
        const modal = document.getElementById('roisSudoModal');
        modal.classList.add('is-open');
        window.RoisDialog && window.RoisDialog.open(modal, roisCloseSudo);
        setTimeout(() => document.getElementById('roisSudoPassword').focus(), 40);
    });
}
function roisCloseSudo() {
    const modal = document.getElementById('roisSudoModal');
    modal.classList.remove('is-open');
    window.RoisDialog && window.RoisDialog.close(modal);
    if (_sudoResolve) { _sudoResolve(false); _sudoResolve = null; }
}
async function roisSubmitSudo() {
    const pw = document.getElementById('roisSudoPassword').value;
    const err = document.getElementById('roisSudoErr');
    const btn = document.getElementById('roisSudoBtn');
    btn.disabled = true; btn.textContent = 'Memeriksa…';
    try {
        const res = await fetch('{{ route("security.sudo.confirm") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': ROIS_CSRF, 'Accept': 'application/json' },
            body: JSON.stringify({ password: pw })
        });
        const d = await res.json().catch(() => ({}));
        if (!res.ok || !d.ok) {
            err.textContent = d.message || 'Password owner tidak valid.';
            err.classList.remove('hidden');
            return;
        }
        const modal = document.getElementById('roisSudoModal');
        modal.classList.remove('is-open');
        window.RoisDialog && window.RoisDialog.close(modal);
        if (_sudoResolve) { _sudoResolve(true); _sudoResolve = null; }
    } finally {
        btn.disabled = false; btn.textContent = 'Konfirmasi';
    }
}
document.getElementById('roisSudoPassword')?.addEventListener('keydown', (e) => { if (e.key === 'Enter') roisSubmitSudo(); });

// Unified Fetch Helper with CSRF + Automatic Sudo 423 Retry (fixes missing roisFetch!)
window.roisFetch = async function (url, opts = {}) {
    const method = (opts.method || 'GET').toUpperCase();
    const headers = Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': ROIS_CSRF }, opts.headers || {});
    let body = opts.body;
    if (body && typeof body === 'object' && !(body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify(body);
    }
    let res = await fetch(url, { method, headers, body, credentials: 'same-origin' });
    if (res.status === 423) {
        const cloned = await res.clone().json().catch(() => ({}));
        if (cloned.code === 'SUDO_REQUIRED' || cloned.message) {
            const ok = await roisRequireSudo();
            if (ok) res = await fetch(url, { method, headers, body, credentials: 'same-origin' });
        }
    }
    return res;
};

async function roisApiPost(u, p = {}) {
    const r = await window.roisFetch(u, { method: 'POST', body: p });
    const d = await r.json().catch(() => ({}));
    return { ok: r.ok && d.ok !== false, status: r.status, data: d };
}

window.roisOpenPalette = () => window.roisOpenCmdPalette && window.roisOpenCmdPalette();

window.__roisCmdTelemetry = { cpu: 0, ram: 0, rx: 0, tx: 0 };
window.roisStream = (function () {
    const subs = new Set();
    let es = null, ri = 0, tm = null;
    const ds = [1000, 2000, 5000, 15000, 30000];
    const pill = document.getElementById('roisLivePill');
    function sp(c, t) { if (!pill) return; pill.className = 'rs-pill rs-mono ' + c; pill.textContent = t; }
    function conn() {
        if (es || document.visibilityState === 'hidden') return;
        try { es = new EventSource('/command/stream/live'); } catch (e) { return; }
        es.onopen = () => { ri = 0; sp('rs-pill-ok', '● Live'); };
        es.onmessage = (ev) => {
            try {
                const d = JSON.parse(ev.data);
                window.__roisCmdTelemetry = {
                    cpu: Number(d.cpu?.total_pct ?? 0),
                    ram: Number(d.memory?.used_pct ?? 0),
                    rx: Number(d.network?.rx_kbps ?? 0),
                    tx: Number(d.network?.tx_kbps ?? 0)
                };
                subs.forEach((fn) => fn(d));
                sp('rs-pill-ok', `● Live ${Math.round(d.cpu?.total_pct ?? 0)}%`);
            } catch (e) {}
        };
        es.onerror = () => {
            disc();
            if (document.visibilityState === 'hidden') return;
            sp('rs-pill-warn', '● Reconnecting…');
            tm = setTimeout(conn, ds[Math.min(ri++, ds.length - 1)]);
        };
    }
    function disc() { if (tm) { clearTimeout(tm); tm = null; } if (es) { es.close(); es = null; } }
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') { disc(); sp('rs-pill-signal', '● Paused'); }
        else conn();
    });
    if (document.visibilityState !== 'hidden') conn();
    return { subscribe: (fn) => subs.add(fn), connect: conn, disconnect: disc };
})();
</script>
@stack('scripts')
@endsection
