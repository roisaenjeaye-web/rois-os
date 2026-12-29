@extends('layouts.app')

@section('title', 'Masuk Owner — rois-os')

@section('content')
<div class="grid min-h-screen grid-cols-1 lg:grid-cols-12">
    {{-- Left Interactive 3D Architectural Stage --}}
    <section class="relative hidden flex-col justify-between overflow-hidden border-r border-[var(--rs-border)] bg-[var(--rs-surface-1)] p-10 lg:col-span-7 lg:flex">
        <div class="relative z-10 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[var(--rs-cta-bg)] text-xs font-extrabold text-[var(--rs-cta-ink)]">R</span>
                <span class="text-base font-bold tracking-tight text-[var(--rs-ink)]">rois-os</span>
            </div>
            <span class="rs-pill rs-mono">Asia/Jakarta · WIB</span>
        </div>

        <div class="relative z-10 my-auto flex flex-col items-center">
            <div class="rs-canvas-stage h-[380px] w-full max-w-[540px]">
                <canvas data-rois-3d="login-core" aria-label="Visualisasi 3D Geodesic Telemetry Core interaktif"></canvas>
                <div class="pointer-events-none absolute bottom-3.5 left-4 right-4 flex items-center justify-between text-[11px] text-[var(--rs-muted)]">
                    <span class="rs-mono">ROIS CORE · 3D TELEMETRY</span>
                    <span>Geser untuk memutar</span>
                </div>
            </div>

            <div class="mt-7 w-full max-w-[540px] space-y-2">
                <h2 class="text-2xl font-bold tracking-tight text-[var(--rs-ink)]">
                    Kendali penuh kehidupan personal &amp; infrastruktur dalam satu ruang tenang.
                </h2>
                <p class="text-sm leading-relaxed text-[var(--rs-muted)]">
                    Terintegrasi langsung dengan observabilitas VPS real-time, audit keamanan lintas aplikasi, dan ruang kerja harian kuliah, finansial, serta bisnis.
                </p>
            </div>
        </div>

        <div class="relative z-10 flex items-center justify-between text-xs text-[var(--rs-subtle)]">
            <span class="rs-mono">Owner Control Plane</span>
            <span class="rs-mono">TiDB Cloud · Sudo Protected</span>
        </div>
    </section>

    {{-- Right Executive Auth Panel --}}
    <main id="rois-main-content" class="flex flex-col justify-between px-5 py-8 sm:px-10 lg:col-span-5 lg:px-12">
        <div class="mx-auto flex w-full max-w-sm items-center justify-between">
            <div class="flex items-center gap-2 lg:invisible">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[var(--rs-cta-bg)] text-xs font-extrabold text-[var(--rs-cta-ink)]">R</span>
                <span class="text-base font-bold tracking-tight text-[var(--rs-ink)]">rois-os</span>
            </div>
            <button type="button" onclick="window.roisToggleTheme && window.roisToggleTheme()"
                    aria-label="Ganti tema gelap atau terang"
                    class="rs-btn-ghost h-9 w-9 p-0">
                <span class="theme-icon-sun" aria-hidden="true">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                </span>
                <span class="theme-icon-moon" aria-hidden="true">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                </span>
            </button>
        </div>

        <div class="rs-enter mx-auto my-8 w-full max-w-sm">
            {{-- Compact Mobile 3D Preview Strip --}}
            <div class="rs-canvas-stage mb-6 h-36 w-full lg:hidden">
                <canvas data-rois-3d="login-core" aria-label="Visualisasi 3D Geodesic Core"></canvas>
            </div>

            <div class="mb-6">
                <h1 class="text-2xl font-bold tracking-tight text-[var(--rs-ink)]">Masuk sebagai Owner</h1>
                <p class="mt-1.5 text-sm text-[var(--rs-muted)]">Akses Personal OS dan Server Command Center.</p>
            </div>

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-xl border border-[var(--rs-danger-border)] bg-[var(--rs-danger-soft)] px-4 py-3 text-xs font-medium text-[var(--rs-danger)]">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="username" class="mb-1.5 block text-xs font-semibold text-[var(--rs-muted)]">Username</label>
                    <input id="username" name="username" type="text" autocomplete="username" value="{{ old('username') }}" required autofocus placeholder="rois" class="rs-input">
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-xs font-semibold text-[var(--rs-muted)]">Password</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Masukkan password owner" class="rs-input pr-11">
                        <button type="button" onclick="const i=document.getElementById('password');const s=i.type==='password';i.type=s?'text':'password';this.setAttribute('aria-pressed',s?'true':'false');"
                                aria-label="Tampilkan atau sembunyikan password"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-md p-1.5 text-[var(--rs-subtle)] transition hover:text-[var(--rs-ink)]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" data-loading-label="Memverifikasi…" class="rs-btn-primary mt-2 w-full py-3">
                    <span>Masuk ke Workspace</span>
                </button>
            </form>
        </div>

        <div class="mx-auto flex w-full max-w-sm items-center justify-between text-[11px] text-[var(--rs-subtle)]">
            <span>rois-os Studio</span>
            <span class="rs-mono">Session Encrypted</span>
        </div>
    </main>
</div>
@endsection
