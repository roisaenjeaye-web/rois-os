@extends('layouts.app')

@section('title', 'Login Owner — rois-os')

@section('content')
<div class="flex min-h-screen flex-col justify-between px-4 py-10 sm:px-6">
    <div class="mx-auto flex w-full max-w-md items-center justify-between">
        <div class="flex items-center gap-2.5">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-nova-sky text-nova-accent shadow-md shadow-nova-sky/20">
                <svg class="h-4 w-4 fill-none stroke-current stroke-[2.5]" viewBox="0 0 16 16" stroke-linecap="round">
                    <polyline points="2,12 6,7 10,9 14,4" />
                    <circle cx="14" cy="4" r="1.5" fill="currentColor" stroke="none" />
                </svg>
            </div>
            <span class="font-display text-lg font-extrabold text-nova-text">rois-os</span>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick="toggleRoisTheme()"
                title="Ganti Mode Terang / Gelap"
                aria-label="Ganti Mode Terang atau Gelap"
                class="flex h-8 w-8 items-center justify-center rounded-lg border border-nova-border2 bg-nova-bg2 text-nova-text2 transition hover:border-nova-sky hover:text-nova-sky2"
            >
                <span class="theme-icon-sun">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                    </svg>
                </span>
                <span class="theme-icon-moon">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                    </svg>
                </span>
            </button>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-nova-sky/30 bg-nova-sky/10 px-3 py-1 text-[11px] font-medium uppercase tracking-wider text-nova-sky2">
                <span class="pulse-dot h-1.5 w-1.5 rounded-full bg-nova-sky"></span>
                WIB Serverless
            </span>
        </div>
    </div>

    <div class="mx-auto my-8 w-full max-w-md">
        <div class="silk-reveal nv-card nv-hero-card p-7 shadow-xl sm:p-9">
            <div class="mb-7">
                <div class="mb-3.5 inline-flex items-center gap-2 rounded-full border border-nova-border bg-nova-bg3/90 px-3 py-1 text-[11px] font-medium tracking-wide text-nova-text2">
                    <span class="h-1.5 w-1.5 rounded-full bg-nova-green"></span>
                    Personal Operating System
                </div>
                <h1 class="font-display text-3xl font-extrabold tracking-tight text-nova-text">
                    Selamat datang di <span class="text-nova-sky">rois-os</span>
                </h1>
                <p class="mt-2 text-sm leading-relaxed text-nova-text2">
                    Satu tempat tenang untuk kuliah, absensi 15, keuangan anti-boros, cupang, trading, &amp; Kingdom Jockey.
                </p>
            </div>

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-nova-red/40 bg-nova-red/10 px-4 py-3 text-sm text-nova-red">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="username" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-wider text-nova-text2">
                        Username Owner
                    </label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        autocomplete="username"
                        value="{{ old('username') }}"
                        required
                        autofocus
                        placeholder="rois"
                        class="nv-input w-full px-4 py-3 text-sm"
                    >
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-wider text-nova-text2">
                        Password
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        placeholder="••••••••"
                        class="nv-input w-full px-4 py-3 text-sm"
                    >
                </div>

                <button
                    type="submit"
                    class="nv-btn-primary group flex w-full items-center justify-center gap-2 px-5 py-3.5 text-sm"
                >
                    <span>Masuk ke Command Center</span>
                    <svg class="h-4 w-4 fill-none stroke-current stroke-2 transition-transform duration-300 group-hover:translate-x-1" viewBox="0 0 16 16" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="8" x2="13" y2="8" />
                        <polyline points="9,4 13,8 9,12" />
                    </svg>
                </button>
            </form>
        </div>
    </div>

    <div class="mx-auto flex w-full max-w-md items-center justify-between text-xs text-nova-text3">
        <span>rois-os &bull; Asia/Jakarta (WIB)</span>
        <span>Rp0 Serverless Architecture</span>
    </div>
</div>
@endsection
