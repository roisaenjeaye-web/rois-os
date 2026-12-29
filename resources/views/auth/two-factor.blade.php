@extends('layouts.app')

@section('title', 'Verifikasi 2FA — rois-os')

@section('content')
<main id="rois-main-content" class="flex min-h-screen items-center justify-center px-4 py-10">
    <div class="rs-card rs-enter w-full max-w-sm p-7">
        <div class="mb-5 flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--rs-signal-border)] bg-[var(--rs-signal-soft)] text-[var(--rs-signal)]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </span>
            <div>
                <h1 class="text-base font-bold text-[var(--rs-ink)]">Verifikasi 2FA Owner</h1>
                <p class="text-xs text-[var(--rs-muted)]">Masukkan 6 digit kode TOTP atau recovery code.</p>
            </div>
        </div>
        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-xl border border-[var(--rs-danger-border)] bg-[var(--rs-danger-soft)] px-3.5 py-2.5 text-xs text-[var(--rs-danger)]">
                {{ $errors->first() }}
            </div>
        @endif
        <form method="POST" action="{{ url('/2fa') }}" class="space-y-4">
            @csrf
            <input type="text" name="code" placeholder="000000" autocomplete="one-time-code" required autofocus class="rs-input rs-mono text-center text-lg tracking-[0.2em]">
            <button type="submit" data-loading-label="Memverifikasi…" class="rs-btn-primary w-full py-2.5">Verifikasi &amp; Lanjutkan</button>
        </form>
    </div>
</main>
@endsection
