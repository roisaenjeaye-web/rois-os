@extends('layouts.command')
@section('title', 'Developer & API — ROIS-OS')
@section('page_title', 'Developer & API')

@section('cmd_content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div>
        <h1 class="m-0 text-xl font-bold">Developer Portal &amp; OpenAPI 3.0.3</h1>
        <p class="m-0 mt-0.5 text-xs text-[var(--rois-text-muted)]">Dokumentasi terpusat endpoint rois-os (:8082), rok-db (:8081), &amp; gateway 9Router (127.0.0.1:20128/v1).</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('command.api.openapi') }}" target="_blank" rel="noopener" class="rois-btn rois-btn-primary rois-btn-sm">↗ Buka OpenAPI JSON</a>
        <a href="{{ route('command.api.export-json') }}" class="rois-btn rois-btn-sm">↓ Export JSON (rois-os)</a>
    </div>
</div>

<div class="rois-card mb-4">
    <h2 class="m-0 mb-3 text-sm font-bold">Katalog Endpoint Ekosistem</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="border-b border-[var(--rois-border)]">
                    <th class="py-2 pr-3">Layanan</th>
                    <th class="py-2 pr-3">Method &amp; Endpoint</th>
                    <th class="py-2 pr-3">Akses</th>
                    <th class="py-2">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <tr class="border-b border-[var(--rois-border)]"><td class="py-2.5 pr-3 font-semibold">rois-os</td><td class="py-2.5 pr-3 font-mono">GET /api/health</td><td class="py-2.5 pr-3"><span class="rois-badge rois-badge-ok">Publik (minimal)</span></td><td class="py-2.5 text-[var(--rois-text-muted)]">Status hidup layanan &amp; DB tanpa bocoran versi.</td></tr>
                <tr class="border-b border-[var(--rois-border)]"><td class="py-2.5 pr-3 font-semibold">rois-os</td><td class="py-2.5 pr-3 font-mono">GET /command/api/openapi.json</td><td class="py-2.5 pr-3"><span class="rois-badge rois-badge-info">Owner Auth</span></td><td class="py-2.5 text-[var(--rois-text-muted)]">Spesifikasi OpenAPI 3.0.3 terbaru.</td></tr>
                <tr class="border-b border-[var(--rois-border)]"><td class="py-2.5 pr-3 font-semibold">rois-os</td><td class="py-2.5 pr-3 font-mono">GET /command/api/export-json</td><td class="py-2.5 pr-3"><span class="rois-badge rois-badge-info">Owner Auth</span></td><td class="py-2.5 text-[var(--rois-text-muted)]">Portabilitas data (tugas, jadwal, cashflow, trading, goals, catatan).</td></tr>
                <tr class="border-b border-[var(--rois-border)]"><td class="py-2.5 pr-3 font-semibold">rois-os</td><td class="py-2.5 pr-3 font-mono">GET /command/stream/live</td><td class="py-2.5 pr-3"><span class="rois-badge rois-badge-info">Owner Auth</span></td><td class="py-2.5 text-[var(--rois-text-muted)]">SSE telemetri VPS real-time via Nginx auth_request.</td></tr>
                <tr class="border-b border-[var(--rois-border)]"><td class="py-2.5 pr-3 font-semibold">rok-db</td><td class="py-2.5 pr-3 font-mono">GET /api/health</td><td class="py-2.5 pr-3"><span class="rois-badge rois-badge-ok">Publik (minimal)</span></td><td class="py-2.5 text-[var(--rois-text-muted)]">Status hidup layanan rok-db (:8081).</td></tr>
                <tr class="border-b border-[var(--rois-border)]"><td class="py-2.5 pr-3 font-semibold">rok-db</td><td class="py-2.5 pr-3 font-mono">GET /api/internal/rok-summary</td><td class="py-2.5 pr-3"><span class="rois-badge rois-badge-warn">X-Bot-Secret</span></td><td class="py-2.5 text-[var(--rois-text-muted)]">Ringkasan stok kingdom, akun, &amp; antrean order.</td></tr>
                <tr class="border-b border-[var(--rois-border)]"><td class="py-2.5 pr-3 font-semibold">9Router</td><td class="py-2.5 pr-3 font-mono">POST 127.0.0.1:20128/v1/chat/completions</td><td class="py-2.5 pr-3"><span class="rois-badge rois-badge-warn">Localhost Bearer</span></td><td class="py-2.5 text-[var(--rois-text-muted)]">Gateway AI multi-provider gratis &amp; fallback otomatis.</td></tr>
                <tr><td class="py-2.5 pr-3 font-semibold">Ingest</td><td class="py-2.5 pr-3 font-mono">POST /api/general/ingest/*</td><td class="py-2.5 pr-3"><span class="rois-badge rois-badge-danger">Internal / HMAC</span></td><td class="py-2.5 text-[var(--rois-text-muted)]">Ingest metrik host, backup checksum, &amp; audit login.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div class="rois-card">
        <h2 class="m-0 mb-2 text-sm font-bold">Autentikasi &amp; Keamanan</h2>
        <ul class="m-0 pl-4 space-y-1.5 text-xs text-[var(--rois-text-muted)]">
            <li>Aplikasi web menggunakan session cookie terenkripsi Laravel + CSRF token untuk permintaan <code>POST/PUT/DELETE</code>.</li>
            <li>Cross-app admin launch (<code>rois-os</code> → <code>rok-db</code> / <code>email-aja</code>) memakai Cryptographic SSO HMAC anti-replay.</li>
            <li>Aksi sensitif VPS (restart Docker, ban IP, backup, cabut sesi) dilindungi <strong>Sudo Mode 15 menit</strong>.</li>
            <li>Gateway <code>9Router</code> hanya di-bind ke <code>127.0.0.1:20128</code> (tidak terekspos ke publik).</li>
        </ul>
    </div>
    <div class="rois-card">
        <h2 class="m-0 mb-2 text-sm font-bold">Kode Error HTTP Standar</h2>
        <ul class="m-0 pl-4 space-y-1.5 text-xs text-[var(--rois-text-muted)]">
            <li><code>200 OK</code> — Permintaan berhasil diproses.</li>
            <li><code>401 Unauthorized</code> — Sesi belum login atau token tidak valid.</li>
            <li><code>403 Forbidden</code> — Hak akses tidak cukup (operator diblokir dari area admin).</li>
            <li><code>423 Locked</code> — Memerlukan konfirmasi password Sudo Mode.</li>
            <li><code>429 Too Many Requests</code> — Rate-limit / batas RPM provider AI (failover otomatis).</li>
            <li><code>503 Service Unavailable</code> — Gangguan koneksi database atau upstream.</li>
        </ul>
    </div>
</div>
@endsection
