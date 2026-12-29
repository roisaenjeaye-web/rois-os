<!DOCTYPE html>
<html lang="id" class="dark" data-app="rois-os">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta id="metaThemeColor" name="theme-color" content="#09090b">
    <title>@yield('title', 'rois-os — Personal Automation Hub')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script>
        (function () {
            try {
                const savedTheme = localStorage.getItem('rois_theme');
                const theme = savedTheme === 'light' || savedTheme === 'dark' ? savedTheme : 'dark';
                document.documentElement.classList.toggle('dark', theme === 'dark');
                document.documentElement.dataset.theme = theme;

                const meta = document.getElementById('metaThemeColor');
                if (meta) {
                    meta.setAttribute('content', theme === 'dark' ? '#09090b' : '#f8fafc');
                }

                if (localStorage.getItem('rois_sidebar_collapsed') === '1') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261229v3">
    <link rel="stylesheet" href="/shared/rois-shell.css?v=20261229v4">
    <link rel="stylesheet" href="/shared/rois-mobile.css?v=20261229m2">
    <link rel="stylesheet" href="/shared/rois-motion.css?v=20261229a2">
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
        }
    </script>
    <style>
        /* Calm Paper Slate (Light Mode Default) */
        :root {
            --nv-bg: 248 250 252;
            --nv-bg2: 255 255 255;
            --nv-bg3: 244 244 245;
            --nv-bg4: 228 228 231;
            --nv-sky: 79 70 229;
            --nv-sky2: 67 56 202;
            --nv-sky3: 55 48 163;
            --nv-sky4: 238 242 255;
            --nv-text: 9 9 11;
            --nv-text2: 82 82 91;
            --nv-text3: 113 113 122;
            --nv-border: 228 228 231;
            --nv-border2: 212 212 216;
            --nv-green: 5 150 105;
            --nv-red: 220 38 38;
            --nv-amber: 217 119 6;
            --nv-on-accent: 255 255 255;

            --nv-card-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 8px 24px -14px rgba(15, 23, 42, 0.09);
            --nv-hover-shadow: 0 8px 24px -10px rgba(79, 70, 229, 0.16);
            --nv-nav-bg: rgba(255, 255, 255, 0.85);
            --nv-sidebar-bg: rgba(255, 255, 255, 0.94);
            --nv-dock-bg: rgba(255, 255, 255, 0.92);
            --nv-backdrop-bg: rgba(9, 9, 11, 0.55);
            --bg: rgb(var(--nv-bg));
            --bg2: rgb(var(--nv-bg2));
            --bg3: rgb(var(--nv-bg3));
            --bg4: rgb(var(--nv-bg4));
            --sky: rgb(var(--nv-sky));
            --sky2: rgb(var(--nv-sky2));
            --sky3: rgb(var(--nv-sky3));
            --sky4: rgb(var(--nv-sky4));
            --text: rgb(var(--nv-text));
            --text2: rgb(var(--nv-text2));
            --text3: rgb(var(--nv-text3));
            --border: rgb(var(--nv-border));
            --border2: rgb(var(--nv-border2));
            --green: rgb(var(--nv-green));
            --red: rgb(var(--nv-red));
            --amber: rgb(var(--nv-amber));
            --silk: cubic-bezier(0.16, 1, 0.3, 1);
            --silk-fast: cubic-bezier(0.25, 1, 0.4, 1);
        }

        /* Calm Deep Slate (Dark Mode) */
        html.dark {
            --nv-bg: 9 9 11;
            --nv-bg2: 17 17 20;
            --nv-bg3: 24 24 27;
            --nv-bg4: 34 34 39;
            --nv-sky: 99 102 241;
            --nv-sky2: 129 140 248;
            --nv-sky3: 79 70 229;
            --nv-sky4: 30 27 75;
            --nv-text: 244 244 245;
            --nv-text2: 161 161 170;
            --nv-text3: 113 113 122;
            --nv-border: 39 39 42;
            --nv-border2: 63 63 70;
            --nv-green: 16 185 129;
            --nv-red: 239 68 68;
            --nv-amber: 245 158 11;
            --nv-on-accent: 255 255 255;

            --nv-card-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05), 0 1px 3px rgba(0, 0, 0, 0.42), 0 10px 28px -16px rgba(0, 0, 0, 0.65);
            --nv-hover-shadow: 0 12px 28px -12px rgba(99, 102, 241, 0.25);
            --nv-nav-bg: rgba(17, 17, 20, 0.84);
            --nv-sidebar-bg: rgba(17, 17, 20, 0.94);
            --nv-dock-bg: rgba(17, 17, 20, 0.94);
            --nv-backdrop-bg: rgba(0, 0, 0, 0.72);
        }

        html { scroll-behavior: smooth; }

        body {
            background-color: var(--bg);
            color: var(--text);
            font-family: var(--rois-font-sans);
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
            transition: background-color 0.35s var(--silk), color 0.35s var(--silk);
        }

        .font-display {
            font-family: var(--rois-font-sans);
            letter-spacing: -0.025em;
        }

        /* Subtle Quiet Texture (calm, never visually noisy) */
        .nova-grid-bg {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            background-image:
                repeating-linear-gradient(45deg, transparent 0, transparent 139px, rgb(var(--nv-sky) / 0.04) 139px, rgb(var(--nv-sky) / 0.04) 140px),
                repeating-linear-gradient(-45deg, transparent 0, transparent 139px, rgb(var(--nv-sky) / 0.04) 139px, rgb(var(--nv-sky) / 0.04) 140px);
            -webkit-mask-image: radial-gradient(ellipse 80% 60% at 15% 0%, #000 0%, transparent 70%);
            mask-image: radial-gradient(ellipse 80% 60% at 15% 0%, #000 0%, transparent 70%);
        }

        .nova-glow {
            position: fixed;
            top: -240px;
            right: -200px;
            width: 520px;
            height: 520px;
            background: radial-gradient(circle, rgb(var(--nv-sky) / 0.05) 0%, transparent 70%);
            pointer-events: none;
            z-index: 0;
        }

        /* Theme Icon Visibility */
        .theme-icon-sun { display: none; }
        .theme-icon-moon { display: inline-flex; }
        html.dark .theme-icon-sun { display: inline-flex; }
        html.dark .theme-icon-moon { display: none; }

        /* Silk Animations */
        @keyframes badge-pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.45; transform: scale(0.86); }
        }
        @keyframes tab-fade {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .silk-reveal {
            opacity: 0;
            transform: translateY(14px);
            transition: opacity 0.65s var(--silk), transform 0.65s var(--silk);
        }
        .silk-reveal.visible {
            opacity: 1;
            transform: translateY(0);
        }
        .tab-panel-animate {
            animation: tab-fade 0.48s var(--silk) forwards;
        }
        .pulse-dot {
            animation: badge-pulse 2.2s infinite;
        }

        /* Calm Surfaces & Refined Depth */
        .nv-card {
            background: var(--bg2);
            border: 1px solid var(--border);
            border-radius: 20px;
            box-shadow: var(--nv-card-shadow);
            transition: border-color 0.35s var(--silk), transform 0.35s var(--silk), background-color 0.35s var(--silk), box-shadow 0.35s var(--silk);
        }
        html.dark .nv-card {
            box-shadow: inset 0 1px 0 rgb(255 255 255 / 0.04), var(--nv-card-shadow);
        }
        .nv-hero-card {
            background:
                radial-gradient(ellipse 80% 90% at 100% 0%, rgb(var(--nv-sky) / 0.08) 0%, transparent 60%),
                radial-gradient(ellipse 65% 75% at 0% 100%, rgb(var(--nv-green) / 0.05) 0%, transparent 60%),
                var(--bg2);
        }
        .nv-subcard {
            background: var(--bg3);
            border: 1px solid var(--border);
            border-radius: 15px;
            transition: border-color 0.3s var(--silk), transform 0.3s var(--silk), background-color 0.3s var(--silk);
        }
        .nv-subcard:hover {
            border-color: var(--border2);
        }

        .stat-block {
            background: var(--bg2);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 20px;
            position: relative;
            overflow: hidden;
            box-shadow: var(--nv-card-shadow);
            transition: border-color 0.35s var(--silk), transform 0.35s var(--silk), background-color 0.35s var(--silk), box-shadow 0.35s var(--silk);
        }
        html.dark .stat-block {
            box-shadow: inset 0 1px 0 rgb(255 255 255 / 0.04), var(--nv-card-shadow);
        }
        .stat-block:hover {
            border-color: var(--border2);
            box-shadow: var(--nv-hover-shadow);
            transform: translateY(-2px);
        }
        .stat-icon {
            width: 38px;
            height: 38px;
            background: rgb(var(--nv-sky) / 0.1);
            border: 1px solid rgb(var(--nv-sky) / 0.22);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.45s var(--silk);
        }
        .stat-block:hover .stat-icon {
            transform: scale(1.06);
        }

        .nv-bar-fill {
            transition: width 1s var(--silk);
        }

        .nv-btn-primary {
            background: var(--sky);
            border: 1px solid var(--sky);
            color: rgb(var(--nv-on-accent));
            font-weight: 600;
            border-radius: 10px;
            transition: background-color 0.35s var(--silk), border-color 0.35s var(--silk), transform 0.35s var(--silk), box-shadow 0.35s var(--silk);
        }
        .nv-btn-primary:hover {
            background: var(--sky2);
            border-color: var(--sky2);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgb(var(--nv-sky) / 0.2);
        }

        .nv-btn-ghost {
            background: transparent;
            border: 1px solid var(--border2);
            color: var(--text2);
            border-radius: 10px;
            transition: border-color 0.35s var(--silk), color 0.35s var(--silk), background-color 0.35s var(--silk);
        }
        .nv-btn-ghost:hover {
            border-color: var(--sky);
            color: var(--sky2);
            background: rgb(var(--nv-sky) / 0.07);
        }

        .nv-input {
            background: var(--bg2);
            border: 1px solid var(--border2);
            color: var(--text);
            border-radius: 10px;
            transition: border-color 0.3s var(--silk), box-shadow 0.3s var(--silk), background-color 0.35s var(--silk);
        }
        html.dark .nv-input {
            background: var(--bg);
            border-color: var(--border);
        }
        .nv-input::placeholder {
            color: var(--text3);
        }
        .nv-input:focus {
            outline: none;
            border-color: var(--sky);
            box-shadow: 0 0 0 3px rgb(var(--nv-sky) / 0.14);
        }

        /* Sticky glass navbar */
        .nv-nav {
            background: var(--nv-nav-bg);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border-bottom: 1px solid var(--border);
            transition: background-color 0.35s var(--silk), border-color 0.35s var(--silk);
        }

        /* Animated Collapsible Sidebar (Desktop & Mobile Slide-Over) */
        .nv-sidebar {
            background: var(--nv-sidebar-bg);
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            will-change: transform, width;
            transition: background-color 0.35s var(--silk), border-color 0.35s var(--silk);
        }

        .nv-sidebar-backdrop {
            position: fixed;
            inset: 0;
            background: var(--nv-backdrop-bg);
            backdrop-filter: blur(7px);
            -webkit-backdrop-filter: blur(7px);
            z-index: 90;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.4s var(--silk);
        }

        body.sidebar-mobile-open .nv-sidebar-backdrop {
            opacity: 1;
            pointer-events: auto;
        }

        .nv-nav-item {
            position: relative;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 9px 12px;
            border-radius: 12px;
            border: 1px solid transparent;
            color: var(--text2);
            font-size: 13px;
            font-weight: 500;
            transition: background-color 0.3s var(--silk), border-color 0.3s var(--silk), color 0.3s var(--silk), transform 0.3s var(--silk);
        }

        .nv-nav-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 22%;
            bottom: 22%;
            width: 3px;
            border-radius: 0 4px 4px 0;
            background: var(--sky);
            opacity: 0;
            transform: scaleY(0.25);
            transition: opacity 0.35s var(--silk), transform 0.42s var(--silk);
        }

        .nv-nav-item:hover {
            background: rgb(var(--nv-bg3) / 0.9);
            border-color: var(--border);
            color: var(--text);
        }

        .nv-nav-item .nv-icon {
            width: 19px;
            height: 19px;
            flex-shrink: 0;
            transition: transform 0.38s var(--silk), color 0.3s var(--silk);
        }

        .nv-nav-item:hover .nv-icon {
            transform: scale(1.1);
            color: var(--sky2);
        }

        .nv-nav-item.active {
            background: linear-gradient(90deg, rgb(var(--nv-sky4) / 0.95) 0%, rgb(var(--nv-sky4) / 0.45) 100%);
            border-color: rgb(var(--nv-sky) / 0.38);
            color: var(--text);
        }

        .nv-nav-item.active::before {
            opacity: 1;
            transform: scaleY(1);
        }

        .nv-nav-item.active .nv-icon {
            color: var(--sky2);
        }

        .nv-nav-item.is-input-cta {
            background: rgb(var(--nv-sky) / 0.08);
            border-color: rgb(var(--nv-sky) / 0.25);
            color: var(--sky2);
        }

        .nv-nav-item.is-input-cta:hover,
        .nv-nav-item.is-input-cta.active {
            background: linear-gradient(90deg, rgb(var(--nv-sky) / 0.16) 0%, rgb(var(--nv-sky4) / 0.7) 100%);
            border-color: var(--sky);
            color: var(--text);
        }

        .nv-sidebar-label {
            white-space: nowrap;
            overflow: hidden;
            transition: opacity 0.26s var(--silk), max-width 0.42s var(--silk), transform 0.36s var(--silk);
            max-width: 170px;
            opacity: 1;
            transform: translateX(0);
        }

        .nv-collapse-chevron {
            transition: transform 0.46s var(--silk);
        }

        .nv-tooltip {
            display: none;
        }

        @media (max-width: 1023px) {
            .nv-sidebar {
                position: fixed;
                top: 0;
                left: 0;
                bottom: 0;
                width: 286px;
                z-index: 95;
                transform: translate3d(-104%, 0, 0);
                transition: transform 0.48s var(--silk), box-shadow 0.48s var(--silk), background-color 0.35s var(--silk);
            }

            body.sidebar-mobile-open .nv-sidebar {
                transform: translate3d(0, 0, 0);
                box-shadow: 24px 0 64px rgba(0, 0, 0, 0.35);
            }

            .nv-sidebar .nv-nav-item {
                opacity: 0;
                transform: translateX(-16px);
            }

            body.sidebar-mobile-open .nv-sidebar .nv-nav-item {
                opacity: 1;
                transform: translateX(0);
                transition:
                    opacity 0.4s var(--silk) var(--nav-delay, 0ms),
                    transform 0.46s var(--silk) var(--nav-delay, 0ms),
                    background-color 0.3s var(--silk),
                    border-color 0.3s var(--silk),
                    color 0.3s var(--silk);
            }
        }

        @media (min-width: 1024px) {
            .nv-sidebar {
                position: sticky;
                top: 0;
                height: 100vh;
                width: 266px;
                flex-shrink: 0;
                z-index: 45;
                transition: width 0.46s var(--silk), background-color 0.35s var(--silk), border-color 0.35s var(--silk);
            }

            html.sidebar-collapsed .nv-sidebar {
                width: 78px;
            }

            html.sidebar-collapsed .nv-sidebar-label {
                opacity: 0;
                max-width: 0;
                transform: translateX(-8px);
                pointer-events: none;
            }

            html.sidebar-collapsed .nv-group-title {
                opacity: 0;
                height: 1px;
                padding: 0;
                margin: 10px 10px;
                background: var(--border);
                overflow: hidden;
            }

            html.sidebar-collapsed .nv-nav-item {
                justify-content: center;
                padding: 10px;
                gap: 0;
            }

            html.sidebar-collapsed .nv-brand-wrap {
                justify-content: center;
            }

            html.sidebar-collapsed .nv-collapse-chevron {
                transform: rotate(180deg);
            }

            html.sidebar-collapsed .nv-sidebar-footer-actions {
                flex-direction: column;
                align-items: center;
            }

            html.sidebar-collapsed .nv-nav-item .nv-tooltip {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                position: absolute;
                left: calc(100% + 12px);
                top: 50%;
                transform: translateY(-50%) translateX(-6px) scale(0.95);
                background: var(--bg2);
                border: 1px solid var(--border2);
                color: var(--text);
                padding: 6px 11px;
                border-radius: 9px;
                font-size: 12px;
                font-weight: 600;
                white-space: nowrap;
                pointer-events: none;
                opacity: 0;
                box-shadow: 0 12px 28px rgba(15, 23, 42, 0.22);
                z-index: 80;
                transition: opacity 0.25s var(--silk), transform 0.3s var(--silk);
            }

            html.sidebar-collapsed .nv-nav-item:hover .nv-tooltip {
                opacity: 1;
                transform: translateY(-50%) translateX(0) scale(1);
            }
        }

        /* Animated Hamburger Lines */
        .nv-burger-line {
            display: block;
            width: 18px;
            height: 2px;
            border-radius: 99px;
            background: currentColor;
            transition: transform 0.38s var(--silk), opacity 0.26s var(--silk);
        }

        body.sidebar-mobile-open #mobileMenuToggle .nv-burger-top {
            transform: translateY(6px) rotate(45deg);
        }

        body.sidebar-mobile-open #mobileMenuToggle .nv-burger-mid {
            opacity: 0;
            transform: scaleX(0);
        }

        body.sidebar-mobile-open #mobileMenuToggle .nv-burger-bot {
            transform: translateY(-6px) rotate(-45deg);
        }

        /* Mobile Floating Bottom Dock */
        .mobile-dock {
            background: var(--nv-dock-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--border2);
            box-shadow: 0 14px 36px rgba(15, 23, 42, 0.22);
            padding-bottom: env(safe-area-inset-bottom, 0px);
            transition: background-color 0.35s var(--silk), border-color 0.35s var(--silk);
        }

        /* Clean scrollbars */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
    <link rel="stylesheet" href="/css/rois-design-system.css?v=20261228v2">
</head>
<body data-app="rois-os" id="rois-body" class="min-h-screen antialiased selection:bg-nova-sky/25 selection:text-nova-text">
    <a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>
    @php
        $ephemeralDatabase = config('database.default') === 'sqlite'
            && str_starts_with((string) config('database.connections.sqlite.database'), '/tmp/');
    @endphp
    @if ($ephemeralDatabase)
        <div class="relative z-10 mx-auto w-full max-w-[1280px] px-4 pt-3 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-nova-amber/50 bg-nova-amber/10 px-4 py-3 text-xs leading-relaxed text-nova-amber">
                <strong>Mode database sementara aktif.</strong>
                Kredensial MySQL/TiDB belum terpasang, jadi data disimpan di SQLite <code>/tmp</code> dan akan hilang saat instance Vercel dingin.
                Set <code>DB_CONNECTION=mysql</code>, <code>DB_HOST</code>, <code>DB_PORT</code>, <code>DB_DATABASE</code>, <code>DB_USERNAME</code>, <code>DB_PASSWORD</code> di Vercel lalu jalankan <code>php artisan migrate --force</code>.
            </div>
        </div>
    @endif

    <div class="nova-grid-bg" aria-hidden="true"></div>
    <div class="nova-glow" aria-hidden="true"></div>

    <div class="relative z-10">
        @yield('content')
    </div>

    {{-- Global Custom Confirm Modal (replaces native browser confirm dialogs) --}}
    <div
        id="nvConfirmModal"
        class="fixed inset-0 z-[130] hidden items-center justify-center bg-slate-900/45 p-4 backdrop-blur-sm dark:bg-black/65"
        onclick="if (event.target === this) closeConfirmModal()"
    >
        <div class="nv-card w-full max-w-sm p-6 shadow-2xl">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-nova-red/30 bg-nova-red/10 text-nova-red">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 6h18" />
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                    </svg>
                </div>
                <div>
                    <h3 class="font-display text-base font-bold text-nova-text">Konfirmasi Hapus</h3>
                    <p id="nvConfirmMessage" class="mt-1 text-xs leading-relaxed text-nova-text2">Yakin ingin menghapus data ini?</p>
                </div>
            </div>
            <div class="mt-5 flex items-center justify-end gap-2">
                <button type="button" onclick="closeConfirmModal()" class="nv-btn-ghost px-4 py-2 text-xs font-medium">
                    Batal
                </button>
                <button type="button" id="nvConfirmProceedBtn" class="rounded-xl border border-nova-red bg-nova-red px-4 py-2 text-xs font-semibold text-white transition hover:opacity-90">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>

    {{-- Floating Toast Stack --}}
    <div id="nvToastContainer" class="pointer-events-none fixed bottom-20 right-4 z-[125] flex max-w-xs flex-col gap-2 lg:bottom-5"></div>

    <script>
        function toggleRow(id) {
            const el = document.getElementById(id);
            if (el) {
                el.classList.toggle('hidden');
            }
        }

        window.showToast = function (message, type = 'success') {
            const container = document.getElementById('nvToastContainer');
            if (!container || !message) return;

            const toast = document.createElement('div');
            const colorCls = type === 'error'
                ? 'border-nova-red/40 bg-nova-bg2 text-nova-red'
                : 'border-nova-green/40 bg-nova-bg2 text-nova-green';
            toast.className = `pointer-events-auto flex items-center gap-2.5 rounded-2xl border px-4 py-3 text-xs font-medium shadow-lg transition-all duration-300 ${colorCls}`;

            const dot = document.createElement('span');
            dot.className = `h-2 w-2 shrink-0 rounded-full ${type === 'error' ? 'bg-nova-red' : 'bg-nova-green'}`;
            const text = document.createElement('span');
            text.className = 'text-nova-text';
            text.textContent = message;

            toast.appendChild(dot);
            toast.appendChild(text);
            container.appendChild(toast);

            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(8px)';
                setTimeout(() => toast.remove(), 300);
            }, 3400);
        };

        let pendingConfirmForm = null;

        function closeConfirmModal() {
            const modal = document.getElementById('nvConfirmModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
            pendingConfirmForm = null;
        }

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            const confirmMsg = form.dataset.confirm;
            if (!confirmMsg || form.dataset.confirmed === '1') return;

            event.preventDefault();
            pendingConfirmForm = form;
            const msgEl = document.getElementById('nvConfirmMessage');
            const modal = document.getElementById('nvConfirmModal');
            if (msgEl) msgEl.textContent = confirmMsg;
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        });

        document.getElementById('nvConfirmProceedBtn')?.addEventListener('click', function () {
            if (!pendingConfirmForm) return;
            pendingConfirmForm.dataset.confirmed = '1';
            const formToSubmit = pendingConfirmForm;
            closeConfirmModal();
            formToSubmit.submit();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeConfirmModal();
            }
        });

        function toggleRoisTheme() {
            const root = document.documentElement;
            const nextIsDark = !root.classList.contains('dark');
            const theme = nextIsDark ? 'dark' : 'light';

            root.classList.toggle('dark', nextIsDark);
            root.dataset.theme = theme;
            localStorage.setItem('rois_theme', theme);

            const meta = document.getElementById('metaThemeColor');
            if (meta) {
                meta.setAttribute('content', nextIsDark ? '#09090b' : '#f8fafc');
            }

            window.dispatchEvent(new CustomEvent('rois:theme-changed', { detail: { theme } }));
        }

        document.addEventListener('DOMContentLoaded', function () {
            // Silk reveal observer
            const reveals = document.querySelectorAll('.silk-reveal');
            if ('IntersectionObserver' in window) {
                const revealObs = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('visible');
                            revealObs.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.08 });

                reveals.forEach((el, index) => {
                    el.style.transitionDelay = `${(index % 5) * 60}ms`;
                    revealObs.observe(el);
                });
            } else {
                reveals.forEach((el) => el.classList.add('visible'));
            }

            // Animate progress / stat bars smoothly
            requestAnimationFrame(() => {
                document.querySelectorAll('[data-bar-width]').forEach((bar) => {
                    setTimeout(() => {
                        bar.style.width = bar.dataset.barWidth;
                    }, 120);
                });
            });

            // Smooth count-up for numeric KPIs
            document.querySelectorAll('[data-countup]').forEach((el) => {
                const target = parseFloat(el.dataset.countup);
                if (Number.isNaN(target)) return;
                const prefix = el.dataset.prefix || '';
                const suffix = el.dataset.suffix || '';
                const decimals = parseInt(el.dataset.decimals || '0', 10);
                const formatId = el.dataset.format === 'id';
                const duration = 900;
                let startTime = null;

                function step(ts) {
                    if (!startTime) startTime = ts;
                    const progress = Math.min((ts - startTime) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    const val = target * eased;

                    let formatted;
                    if (formatId) {
                        formatted = Math.round(val).toLocaleString('id-ID');
                    } else if (decimals > 0) {
                        formatted = val.toFixed(decimals);
                    } else {
                        formatted = Math.round(val).toString();
                    }

                    el.textContent = `${prefix}${formatted}${suffix}`;
                    if (progress < 1) {
                        requestAnimationFrame(step);
                    }
                }

                requestAnimationFrame(step);
            });
        });
    </script>
    <x-rois.command-palette app="rois-os" />
<script src="/shared/rois-shell.js?v=20261229m4"></script>
<script>
window.toggleSidebarCollapse=window.toggleSidebarCollapse||function(){const c=document.documentElement.classList.toggle('sidebar-collapsed');try{localStorage.setItem('rois_sidebar_collapsed',c?'1':'0');}catch(e){}};
window.toggleMobileSidebar=window.toggleMobileSidebar||function(){const sb=document.getElementById('appSidebar'),bd=document.getElementById('sidebarBackdrop');if(!sb)return;const o=!sb.classList.contains('open');sb.classList.toggle('open',o);sb.classList.toggle('is-open',o);if(bd)bd.classList.toggle('open',o);document.body.style.overflow=o?'hidden':'';};
window.closeMobileSidebar=window.closeMobileSidebar||function(){const sb=document.getElementById('appSidebar'),bd=document.getElementById('sidebarBackdrop');if(sb){sb.classList.remove('open');sb.classList.remove('is-open');}if(bd)bd.classList.remove('open');document.body.style.overflow='';};
</script>
</body>
</html>
