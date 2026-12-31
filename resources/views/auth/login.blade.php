@extends('layouts.app')

@section('title', 'Masuk Owner — rois-os')

@section('content')
<div class="grid min-h-screen grid-cols-1 lg:grid-cols-12">
    {{-- Left Cinematic 3D Studio Stage --}}
    <section data-3d-scope class="rs-cinema-sheen relative hidden flex-col justify-between overflow-hidden border-r border-[var(--rs-border)] bg-[var(--rs-surface-1)] p-10 lg:col-span-7 lg:flex">
        {{-- Ambient Cinema Studio Render Backdrop --}}
        <img src="/media/studio-login.jpg" alt="" aria-hidden="true" class="rs-media-bg opacity-45 dark:opacity-50">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[var(--rs-bg)] via-[var(--rs-bg)]/55 to-[var(--rs-bg)]/35"></div>

        <div class="relative z-10 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[var(--rs-cta-bg)] text-xs font-extrabold text-[var(--rs-cta-ink)]">R</span>
                <span class="text-base font-bold tracking-tight text-[var(--rs-ink)]">rois-os</span>
            </div>
            <span class="rs-pill rs-mono backdrop-blur">Asia/Jakarta · WIB</span>
        </div>

        <div class="relative z-10 my-auto flex flex-col items-center">
            <div class="rs-canvas-stage rs-tilt relative h-[360px] w-full max-w-[540px] backdrop-blur-sm" style="background:rgba(14,16,22,0.52);">
                <canvas id="loginWebgl3d" data-rois-webgl data-shape="toroid" data-mood="calm" aria-label="Model 3D WebGL interaktif yang dapat diputar 360 derajat"></canvas>
                <div class="absolute top-3 left-3.5 right-3.5 flex items-center justify-between">
                    <span class="rs-mono text-[10.5px] font-semibold tracking-wider text-[var(--rs-muted)]">WEBGL 3D · DRAG 360° / KLIK PULSE</span>
                    <div class="rs-chip-group" role="group" aria-label="Pilih bentuk model 3D">
                        <button type="button" data-3d-shape="toroid" data-3d-target="loginWebgl3d" class="rs-chip-btn is-active">Toroid</button>
                        <button type="button" data-3d-shape="crystal" data-3d-target="loginWebgl3d" class="rs-chip-btn">Crystal</button>
                        <button type="button" data-3d-shape="liquid" data-3d-target="loginWebgl3d" class="rs-chip-btn">Liquid</button>
                    </div>
                </div>
            </div>

            <div class="mt-6 w-full max-w-[540px] space-y-2">
                <h2 class="text-2xl font-bold tracking-tight text-[var(--rs-ink)]">
                    Kendali penuh kehidupan personal &amp; infrastruktur dalam satu ruang tenang.
                </h2>
                <p class="text-sm leading-relaxed text-[var(--rs-muted)]">
                    Observabilitas VPS real-time, audit keamanan lintas aplikasi, dan ruang kerja harian kuliah, finansial, serta bisnis.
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
            <button type="button" onclick="window.roisToggleTheme && window.roisToggleTheme()" aria-label="Ganti tema gelap atau terang" class="rs-btn-ghost h-9 w-9 p-0">
                <span class="theme-icon-sun" aria-hidden="true"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l1.41 1.41"/></svg></span>
                <span class="theme-icon-moon" aria-hidden="true"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg></span>
            </button>
        </div>

        <div class="rs-enter mx-auto my-8 w-full max-w-sm">
            {{-- Mobile Interactive 3D Stage --}}
            <div data-3d-scope class="rs-canvas-stage relative mb-6 h-48 w-full overflow-hidden bg-[#0b1120] lg:hidden">
                <img src="/media/studio-login.jpg" alt="" aria-hidden="true" class="rs-media-bg opacity-45">
                <canvas id="loginWebgl3dMobile" data-rois-webgl data-shape="toroid" data-mood="cobalt" class="relative z-10" aria-label="Model 3D interaktif"></canvas>
                <div class="rs-chip-group absolute bottom-2 right-2 z-20" role="group" aria-label="Pilih bentuk 3D">
                    <button type="button" data-3d-shape="toroid" data-3d-target="loginWebgl3dMobile" class="rs-chip-btn is-active">Toroid</button>
                    <button type="button" data-3d-shape="crystal" data-3d-target="loginWebgl3dMobile" class="rs-chip-btn">Crystal</button>
                    <button type="button" data-3d-shape="liquid" data-3d-target="loginWebgl3dMobile" class="rs-chip-btn">Liquid</button>
                </div>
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
