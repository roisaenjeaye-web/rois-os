<!DOCTYPE html>
<html lang="id" data-theme="light" data-app="rois-os">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta id="metaThemeColor" name="theme-color" content="#f8fafd">
    <title>@if($errors->any())Error: @endif @yield('title', 'rois-os — Personal & Command Studio')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script>
        (function () {
            try {
                const savedTheme = localStorage.getItem('rois_theme');
                const theme = savedTheme === 'light' || savedTheme === 'dark' ? savedTheme : 'light';
                document.documentElement.classList.toggle('dark', theme === 'dark');
                document.documentElement.dataset.theme = theme;
                const meta = document.getElementById('metaThemeColor');
                if (meta) meta.setAttribute('content', theme === 'dark' ? '#0a0b0e' : '#f5f6f8');
                if (localStorage.getItem('rois_sidebar_collapsed') === '1') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Urbanist:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261229v3">
    <link rel="stylesheet" href="/shared/rois-shell.css?v=20261229v4">
    <link rel="stylesheet" href="/shared/rois-mobile.css?v=20261229m2">
    <link rel="stylesheet" href="/css/rois-design-system.css?v=20261228v2">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        display: ['Plus Jakarta Sans', 'sans-serif'],
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    },
                    colors: {
                        nova: {
                            bg: 'rgb(var(--nv-bg) / <alpha-value>)',
                            bg2: 'rgb(var(--nv-bg2) / <alpha-value>)',
                            bg3: 'rgb(var(--nv-bg3) / <alpha-value>)',
                            bg4: 'rgb(var(--nv-bg4) / <alpha-value>)',
                            sky: 'rgb(var(--nv-sky) / <alpha-value>)',
                            sky2: 'rgb(var(--nv-sky2) / <alpha-value>)',
                            sky3: 'rgb(var(--nv-sky3) / <alpha-value>)',
                            sky4: 'rgb(var(--nv-sky4) / <alpha-value>)',
                            text: 'rgb(var(--nv-text) / <alpha-value>)',
                            text2: 'rgb(var(--nv-text2) / <alpha-value>)',
                            text3: 'rgb(var(--nv-text3) / <alpha-value>)',
                            border: 'rgb(var(--nv-border) / <alpha-value>)',
                            border2: 'rgb(var(--nv-border2) / <alpha-value>)',
                            green: 'rgb(var(--nv-green) / <alpha-value>)',
                            red: 'rgb(var(--nv-red) / <alpha-value>)',
                            amber: 'rgb(var(--nv-amber) / <alpha-value>)',
                            accent: 'rgb(var(--nv-on-accent) / <alpha-value>)',
                        }
                    }
                }
            }
        };
    </script>
    <style>
        .theme-icon-sun { display: none; }
        .theme-icon-moon { display: inline-flex; }
        html.dark .theme-icon-sun { display: inline-flex; }
        html.dark .theme-icon-moon { display: none; }
        .nv-burger-line { display: block; width: 17px; height: 1.75px; border-radius: 99px; background: currentColor; transition: transform 280ms var(--rs-ease), opacity 200ms ease; }
        body.sidebar-mobile-open #mobileMenuToggle .nv-burger-top { transform: translateY(5.5px) rotate(45deg); }
        body.sidebar-mobile-open #mobileMenuToggle .nv-burger-mid { opacity: 0; }
        body.sidebar-mobile-open #mobileMenuToggle .nv-burger-bot { transform: translateY(-5.5px) rotate(-45deg); }
        .nv-sidebar-backdrop { position: fixed; inset: 0; background: rgba(5,7,11,0.62); backdrop-filter: blur(5px); z-index: 90; opacity: 0; pointer-events: none; transition: opacity 260ms var(--rs-ease); }
        body.sidebar-mobile-open .nv-sidebar-backdrop, .nv-sidebar-backdrop.open, .nv-sidebar-backdrop.is-open { opacity: 1; pointer-events: auto; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .nv-bar-fill { transition: width 780ms var(--rs-ease); }
        .workout-3d-stage { perspective: 900px; }
        .workout-3d-card { position: relative; transform-style: preserve-3d; transition: transform 520ms var(--rs-ease); }
        .workout-3d-card.is-back { transform: rotateY(180deg); }
        .workout-3d-face { position: absolute; inset: 0; backface-visibility: hidden; }
        .workout-3d-face.is-back-face { transform: rotateY(180deg); }
        .muscle-zone { cursor: pointer; opacity: 0.72; transition: opacity 180ms ease, filter 180ms ease; }
        .muscle-zone:hover, .muscle-zone.is-selected { opacity: 1; filter: drop-shadow(0 0 8px rgba(88,153,255,0.65)); }
    </style>
    <link rel="stylesheet" href="/css/rois-studio.css?v=20261230w3">
    <link rel="stylesheet" href="/css/rois-telemetry-v2.css?v=20261230v3">
</head>
<body data-app="rois-os" id="rois-body" class="min-h-screen antialiased selection:bg-[var(--rs-signal-soft)] selection:text-[var(--rs-ink)]">
    <a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>
    <div class="nova-grid-bg" aria-hidden="true"></div>

    <div class="relative z-10">
        @yield('content')
    </div>

    {{-- Unified Accessible Confirmation Modal --}}
    <div id="nvConfirmModal" role="alertdialog" aria-modal="true" aria-labelledby="nvConfirmTitle" aria-describedby="nvConfirmMessage"
         class="fixed inset-0 z-[130] hidden items-center justify-center bg-black/65 p-4 backdrop-blur-sm"
         onclick="if (event.target === this) closeConfirmModal()">
        <div class="rs-card w-full max-w-sm p-6 shadow-2xl">
            <div class="flex items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[var(--rs-danger-border)] bg-[var(--rs-danger-soft)] text-[var(--rs-danger)]">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                </div>
                <div>
                    <h3 id="nvConfirmTitle" class="text-sm font-bold text-[var(--rs-ink)]">Konfirmasi Tindakan</h3>
                    <p id="nvConfirmMessage" class="mt-1 text-xs leading-relaxed text-[var(--rs-muted)]">Yakin ingin melanjutkan?</p>
                </div>
            </div>
            <div class="mt-5 flex items-center justify-end gap-2">
                <button type="button" onclick="closeConfirmModal()" class="rs-btn-ghost px-3.5 py-2 text-xs">Batal</button>
                <button type="button" id="nvConfirmProceedBtn" class="rounded-lg border border-[var(--rs-danger-border)] bg-[var(--rs-danger)] px-3.5 py-2 text-xs font-semibold text-white transition hover:opacity-90">Ya, Lanjutkan</button>
            </div>
        </div>
    </div>

    <div id="nvToastContainer" role="status" aria-live="polite" class="pointer-events-none fixed bottom-20 right-4 z-[125] flex max-w-xs flex-col gap-2 lg:bottom-5"></div>

    <script>
        function toggleRow(id) { const el = document.getElementById(id); if (el) el.classList.toggle('hidden'); }

        window.showToast = function (message, type = 'success') {
            const container = document.getElementById('nvToastContainer');
            if (!container || !message) return;
            const toast = document.createElement('div');
            const border = type === 'error' ? 'var(--rs-danger-border)' : 'var(--rs-ok-border)';
            const dotCol = type === 'error' ? 'var(--rs-danger)' : 'var(--rs-ok)';
            toast.style.cssText = `background:var(--rs-surface-1);border:1px solid ${border};color:var(--rs-ink);`;
            toast.className = 'pointer-events-auto flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-xs font-medium shadow-lg transition-all duration-300';
            toast.innerHTML = `<span style="background:${dotCol}" class="h-2 w-2 shrink-0 rounded-full"></span>`;
            const span = document.createElement('span');
            span.textContent = message;
            toast.appendChild(span);
            container.appendChild(toast);
            setTimeout(() => { toast.style.opacity = '0'; toast.style.transform = 'translateY(6px)'; setTimeout(() => toast.remove(), 260); }, 3400);
        };

        let pendingConfirmForm = null;
        let pendingConfirmCallback = null;

        window.openConfirmDialog = function (msg, onProceed, title = 'Konfirmasi Tindakan') {
            pendingConfirmForm = null;
            pendingConfirmCallback = onProceed;
            const modal = document.getElementById('nvConfirmModal');
            document.getElementById('nvConfirmTitle').textContent = title;
            document.getElementById('nvConfirmMessage').textContent = msg;
            modal.classList.remove('hidden'); modal.classList.add('flex');
            window.RoisDialog && window.RoisDialog.open(modal, closeConfirmModal);
        };

        function closeConfirmModal() {
            const modal = document.getElementById('nvConfirmModal');
            if (modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); window.RoisDialog && window.RoisDialog.close(modal); }
            pendingConfirmForm = null;
            pendingConfirmCallback = null;
        }

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            const confirmMsg = form.dataset.confirm;
            if (!confirmMsg || form.dataset.confirmed === '1') return;
            event.preventDefault();
            pendingConfirmForm = form;
            pendingConfirmCallback = null;
            const modal = document.getElementById('nvConfirmModal');
            document.getElementById('nvConfirmTitle').textContent = 'Konfirmasi Hapus';
            document.getElementById('nvConfirmMessage').textContent = confirmMsg;
            modal.classList.remove('hidden'); modal.classList.add('flex');
            window.RoisDialog && window.RoisDialog.open(modal, closeConfirmModal);
        });

        document.getElementById('nvConfirmProceedBtn')?.addEventListener('click', function () {
            const formToSubmit = pendingConfirmForm;
            const cb = pendingConfirmCallback;
            closeConfirmModal();
            if (formToSubmit) { formToSubmit.dataset.confirmed = '1'; formToSubmit.submit(); }
            else if (typeof cb === 'function') cb();
        });

        document.addEventListener('DOMContentLoaded', function () {
            requestAnimationFrame(() => {
                document.querySelectorAll('[data-bar-width]').forEach((bar) => {
                    setTimeout(() => { bar.style.width = bar.dataset.barWidth; }, 90);
                });
            });
            document.querySelectorAll('[data-countup]').forEach((el) => {
                const target = parseFloat(el.dataset.countup);
                if (Number.isNaN(target)) return;
                const prefix = el.dataset.prefix || '', suffix = el.dataset.suffix || '';
                const decimals = parseInt(el.dataset.decimals || '0', 10), formatId = el.dataset.format === 'id';
                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    el.textContent = `${prefix}${formatId ? Math.round(target).toLocaleString('id-ID') : (decimals > 0 ? target.toFixed(decimals) : Math.round(target))}${suffix}`;
                    return;
                }
                const duration = 680; let start = null;
                function step(ts) {
                    if (!start) start = ts;
                    const p = Math.min((ts - start) / duration, 1), eased = 1 - Math.pow(1 - p, 3), v = target * eased;
                    el.textContent = `${prefix}${formatId ? Math.round(v).toLocaleString('id-ID') : (decimals > 0 ? v.toFixed(decimals) : Math.round(v))}${suffix}`;
                    if (p < 1) requestAnimationFrame(step);
                }
                requestAnimationFrame(step);
            });
        });
    </script>
    <x-rois.command-palette app="rois-os" />
    <script src="/js/rois-ux.js?v=20261230w1"></script>
    <script src="/js/rois-webgl-3d.js?v=20261230w4"></script>
    <script src="/js/rois-canvas-3d.js?v=20261230w1"></script>
    <script src="/js/rois-telemetry-lab.js?v=20261230v3"></script>
    <script src="/shared/rois-shell.js?v=20261229m4"></script>
    <script>
        window.toggleSidebarCollapse = function () {
            const c = document.documentElement.classList.toggle('sidebar-collapsed');
            try { localStorage.setItem('rois_sidebar_collapsed', c ? '1' : '0'); } catch (e) {}
            setTimeout(() => window.dispatchEvent(new Event('resize')), 340);
        };
        window.toggleDesktopSidebar = window.toggleSidebarCollapse;
        window.openMobileSidebar = function () {
            document.body.classList.add('sidebar-mobile-open');
            const sb = document.getElementById('appSidebar'), bd = document.getElementById('sidebarBackdrop');
            if (sb) sb.classList.add('is-open'); if (bd) bd.classList.add('is-open');
            document.body.style.overflow = 'hidden';
            document.getElementById('mobileMenuToggle')?.setAttribute('aria-expanded', 'true');
        };
        window.closeMobileSidebar = function () {
            document.body.classList.remove('sidebar-mobile-open');
            const sb = document.getElementById('appSidebar'), bd = document.getElementById('sidebarBackdrop');
            if (sb) { sb.classList.remove('is-open'); sb.classList.remove('open'); }
            if (bd) { bd.classList.remove('is-open'); bd.classList.remove('open'); }
            document.body.style.overflow = '';
            document.getElementById('mobileMenuToggle')?.setAttribute('aria-expanded', 'false');
        };
        window.toggleMobileSidebar = function () {
            if (document.body.classList.contains('sidebar-mobile-open')) window.closeMobileSidebar();
            else window.openMobileSidebar();
        };
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') window.closeMobileSidebar(); });
    </script>
</body>
</html>
