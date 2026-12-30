@extends('layouts.app')

@section('title', 'Personal OS — rois-os')

@section('content')
@php
    $dailyMetric = $budgetUsage['daily'];

    $pageMetaMap = [
        'overview' => ['title' => 'Overview', 'subtitle' => 'Ringkasan harian', 'input_section' => 'cashflows'],
        'input' => ['title' => 'Input Center', 'subtitle' => 'Formulir entri lengkap', 'input_section' => $activeSection],
        'tasks' => ['title' => 'Tugas & Deadline', 'subtitle' => 'Daftar prioritas WIB', 'input_section' => 'tasks'],
        'schedules' => ['title' => 'Jadwal Kuliah', 'subtitle' => 'Kelas rutin mingguan', 'input_section' => 'schedules'],
        'attendance' => ['title' => 'Absensi 15', 'subtitle' => 'Tracking kehadiran mata kuliah', 'input_section' => 'attendance'],
        'betta' => ['title' => 'Perawatan Cupang', 'subtitle' => 'Status tank & jadwal rawat', 'input_section' => 'betta'],
        'calendar' => ['title' => 'Kalender', 'subtitle' => 'Jadwal terpadu & sync Classroom', 'input_section' => 'tasks'],
        'cashflows' => ['title' => 'Cashflow & Budget', 'subtitle' => 'Arus kas & batas pengeluaran', 'input_section' => 'cashflows'],
        'trades' => ['title' => 'Jurnal Trading XAU', 'subtitle' => 'Performa & setup XAUUSD', 'input_section' => 'trades'],
        'goals' => ['title' => 'Goals & AI Coach', 'subtitle' => 'Target tabungan, ilmu & evaluasi', 'input_section' => 'goals'],
        'lifestyle' => ['title' => 'Workout & Game', 'subtitle' => 'Keseimbangan fisik & gaming', 'input_section' => 'lifestyle'],
        'kingdom' => ['title' => 'Kingdom Jockey', 'subtitle' => 'Order & integrasi webhook', 'input_section' => 'kingdom'],
        'notes' => ['title' => 'Catatan', 'subtitle' => 'Second Brain & arsip ide', 'input_section' => 'notes'],
    ];

    $pageMeta = $pageMetaMap[$activeTab] ?? $pageMetaMap['overview'];
    $defaultDeadline = now('Asia/Jakarta')->addDay()->setTime(20, 0)->format('Y-m-d\TH:i');
@endphp

<div class="relative z-10 flex min-h-screen">
    @include('partials.rois-sidebar', ['activeTab' => $activeTab, 'icsConfigured' => $icsConfigured])

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="rs-topbar">
            <div class="mx-auto flex h-full max-w-[1280px] items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" id="mobileMenuToggle" onclick="toggleMobileSidebar()" aria-label="Buka menu navigasi" aria-expanded="false"
                            class="flex h-9 w-9 shrink-0 flex-col items-center justify-center gap-[4px] rounded-lg border border-[var(--rs-border-strong)] bg-[var(--rs-surface-1)] text-[var(--rs-muted)] lg:hidden">
                        <span class="nv-burger-line nv-burger-top"></span>
                        <span class="nv-burger-line nv-burger-mid"></span>
                        <span class="nv-burger-line nv-burger-bot"></span>
                    </button>
                    <div class="flex min-w-0 items-center gap-2 text-sm">
                        <span class="hidden whitespace-nowrap text-[var(--rs-subtle)] sm:inline xl:hidden">Personal OS</span>
                        <span class="hidden text-[var(--rs-subtle)] sm:inline xl:hidden">/</span>
                        <h1 class="m-0 truncate text-sm font-bold text-[var(--rs-ink)] sm:text-base">{{ $pageMeta['title'] }}</h1>
                    </div>
                </div>

                <nav class="rt-pill-nav hidden xl:inline-flex" aria-label="Navigasi Cepat Personal">
                    <a href="{{ route('dashboard', ['tab' => 'overview']) }}" class="rt-pill-link {{ $activeTab === 'overview' ? 'is-active' : '' }}">Overview</a>
                    <a href="{{ route('dashboard', ['tab' => 'tasks']) }}" class="rt-pill-link {{ $activeTab === 'tasks' ? 'is-active' : '' }}">Tugas</a>
                    <a href="{{ route('dashboard', ['tab' => 'cashflows']) }}" class="rt-pill-link {{ $activeTab === 'cashflows' ? 'is-active' : '' }}">Cashflow</a>
                    <a href="{{ route('dashboard', ['tab' => 'trades']) }}" class="rt-pill-link {{ $activeTab === 'trades' ? 'is-active' : '' }}">Trading</a>
                    <a href="{{ route('dashboard', ['tab' => 'betta']) }}" class="rt-pill-link {{ $activeTab === 'betta' ? 'is-active' : '' }}">Cupang</a>
                    <a href="{{ route('dashboard', ['tab' => 'goals']) }}" class="rt-pill-link {{ $activeTab === 'goals' ? 'is-active' : '' }}">AI Coach</a>
                </nav>

                <div class="flex shrink-0 items-center gap-2">
                    <button type="button" onclick="window.roisToggleTheme && window.roisToggleTheme()" title="Ganti Tema Gelap / Terang" aria-label="Ganti Tema"
                            class="rs-btn-ghost h-8 w-8 rounded-full p-0 inline-flex items-center justify-center">
                        <svg class="theme-icon-sun h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/></svg>
                        <svg class="theme-icon-moon h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/></svg>
                    </button>
                    <span class="hidden items-center gap-2 rounded-lg border border-[var(--rs-border)] bg-[var(--rs-surface-1)] px-2.5 py-1.5 text-[11px] text-[var(--rs-muted)] xl:inline-flex">
                        <span class="rs-mono">{{ $now->format('d M · H:i') }} WIB</span>
                        <span class="opacity-30">|</span>
                        <span class="rs-mono font-semibold {{ $cashflowSummary['balance']['net'] >= 0 ? 'text-[var(--rs-ok)]' : 'text-[var(--rs-danger)]' }}">
                            Rp {{ number_format($cashflowSummary['balance']['net'], 0, ',', '.') }}
                        </span>
                    </span>

                    <button type="button" onclick="window.roisOpenCmdPalette && window.roisOpenCmdPalette()"
                            class="rs-btn-ghost hidden items-center gap-2 px-3 py-1.5 text-xs sm:inline-flex">
                        <svg class="h-3.5 w-3.5 text-[var(--rs-subtle)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <span class="text-[var(--rs-muted)]">Cari…</span>
                        <kbd class="rs-mono rounded border border-[var(--rs-border-strong)] bg-[var(--rs-surface-2)] px-1.5 py-0.5 text-[10px] text-[var(--rs-subtle)]">Ctrl K</kbd>
                    </button>

                    @if ($activeTab === 'input')
                        <a href="{{ route('dashboard', ['tab' => 'overview']) }}" class="rs-btn-ghost px-3.5 py-2 text-xs">← Kembali</a>
                    @else
                        <button type="button" onclick="openQuickCapture('{{ in_array($activeTab, ['cashflows','notes']) ? ($activeTab === 'cashflows' ? 'cashflow' : 'note') : 'task' }}')"
                                class="rs-btn-primary px-3.5 py-2 text-xs">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            <span>Catat Cepat</span>
                        </button>
                    @endif
                </div>
            </div>
        </header>

        <main id="rois-main-content" class="mx-auto w-full max-w-[1280px] flex-1 px-4 pb-24 pt-6 sm:px-6 lg:pb-12 lg:px-8">
            @if (session('success'))
                <div role="status" class="rs-enter mb-5 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[var(--rs-ok-border)] bg-[var(--rs-ok-soft)] px-4 py-3 text-xs font-medium text-[var(--rs-ok)]">
                    <span>{{ session('success') }}</span>
                    @if ($activeTab === 'input' && session('view_tab'))
                        <a href="{{ route('dashboard', ['tab' => session('view_tab')]) }}" class="underline font-semibold">Lihat hasil</a>
                    @endif
                </div>
            @endif

            @if (session('error'))
                <div role="alert" class="rs-enter mb-5 rounded-xl border border-[var(--rs-danger-border)] bg-[var(--rs-danger-soft)] px-4 py-3 text-xs font-medium text-[var(--rs-danger)]">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rs-enter mb-5 rounded-xl border border-[var(--rs-warn-border)] bg-[var(--rs-warn-soft)] px-4 py-3 text-xs text-[var(--rs-warn)]">
                    <p class="font-semibold mb-1">Periksa kembali input berikut:</p>
                    <ul class="list-disc space-y-0.5 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="rs-enter {{ $activeTab === 'overview' ? '' : 'rs-card p-5 sm:p-6' }}">
                @include("dashboard.partials.{$activeTab}")
            </div>
        </main>
    </div>
</div>

{{-- Slide-Over Quick-Capture Drawer --}}
<div id="rsQuickBackdrop" class="rs-backdrop" onclick="closeQuickCapture()"></div>
<aside id="rsQuickDrawer" class="rs-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="rsQuickTitle" aria-hidden="true">
    <div class="flex items-center justify-between border-b border-[var(--rs-border)] px-5 py-4">
        <div>
            <h2 id="rsQuickTitle" class="text-sm font-bold text-[var(--rs-ink)]">Catat Cepat</h2>
            <p class="text-xs text-[var(--rs-muted)]">Simpan langsung tanpa meninggalkan halaman ini (Ctrl J).</p>
        </div>
        <button type="button" onclick="closeQuickCapture()" aria-label="Tutup panel catat cepat" class="rs-btn-ghost h-8 w-8 p-0">✕</button>
    </div>

    <div class="border-b border-[var(--rs-border)] px-5 py-3">
        <div class="rs-mode-switch" style="grid-template-columns: repeat(3, 1fr);" role="tablist">
            <button type="button" role="tab" data-qc-tab="task" onclick="switchQuickTab('task')" class="rs-mode-btn is-active">Tugas</button>
            <button type="button" role="tab" data-qc-tab="cashflow" onclick="switchQuickTab('cashflow')" class="rs-mode-btn">Cashflow</button>
            <button type="button" role="tab" data-qc-tab="note" onclick="switchQuickTab('note')" class="rs-mode-btn">Catatan</button>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto p-5">
        <form id="rsQcPanel-task" method="POST" action="{{ route('dashboard.tasks.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="redirect_tab" value="{{ $activeTab }}">
            <div>
                <label for="qcTaskTitle" class="mb-1.5 block text-xs font-semibold text-[var(--rs-muted)]">Judul Tugas / Janji</label>
                <input id="qcTaskTitle" name="title" type="text" required placeholder="Contoh: Kumpulkan laporan praktikum" class="rs-input">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="qcTaskSource" class="mb-1.5 block text-xs font-semibold text-[var(--rs-muted)]">Kategori</label>
                    <select id="qcTaskSource" name="source" class="rs-input">
                        @foreach (\App\Models\Task::SOURCES as $srcKey => $srcLabel)
                            <option value="{{ $srcKey }}">{{ $srcLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="qcTaskDeadline" class="mb-1.5 block text-xs font-semibold text-[var(--rs-muted)]">Deadline (WIB)</label>
                    <input id="qcTaskDeadline" name="deadline" type="datetime-local" value="{{ $defaultDeadline }}" required class="rs-input rs-mono text-xs">
                </div>
            </div>
            <div>
                <label for="qcTaskLink" class="mb-1.5 block text-xs font-semibold text-[var(--rs-muted)]">Link Referensi (opsional)</label>
                <input id="qcTaskLink" name="link" type="url" placeholder="https://classroom.google.com/…" class="rs-input">
            </div>
            <button type="submit" data-loading-label="Menyimpan…" class="rs-btn-primary w-full py-2.5">Simpan Tugas</button>
        </form>

        <form id="rsQcPanel-cashflow" method="POST" action="{{ route('dashboard.cashflows.store') }}" class="hidden space-y-4">
            @csrf
            <input type="hidden" name="redirect_tab" value="{{ $activeTab }}">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="qcCfType" class="mb-1.5 block text-xs font-semibold text-[var(--rs-muted)]">Jenis</label>
                    <select id="qcCfType" name="type" class="rs-input">
                        <option value="expense">Pengeluaran</option>
                        <option value="income">Pemasukan</option>
                    </select>
                </div>
                <div>
                    <label for="qcCfAmount" class="mb-1.5 block text-xs font-semibold text-[var(--rs-muted)]">Nominal (Rp)</label>
                    <input id="qcCfAmount" name="amount" type="number" min="1" required placeholder="25000" class="rs-input rs-mono">
                </div>
            </div>
            <div>
                <label for="qcCfCat" class="mb-1.5 block text-xs font-semibold text-[var(--rs-muted)]">Kategori</label>
                <input id="qcCfCat" name="category" type="text" required placeholder="Makan, Transport, Order KJ…" class="rs-input">
            </div>
            <div>
                <label for="qcCfNotes" class="mb-1.5 block text-xs font-semibold text-[var(--rs-muted)]">Catatan (opsional)</label>
                <input id="qcCfNotes" name="notes" type="text" placeholder="Detail singkat" class="rs-input">
            </div>
            <button type="submit" data-loading-label="Menyimpan…" class="rs-btn-primary w-full py-2.5">Simpan Transaksi</button>
        </form>

        <form id="rsQcPanel-note" method="POST" action="{{ route('dashboard.notes.store') }}" class="hidden space-y-4">
            @csrf
            <input type="hidden" name="redirect_tab" value="{{ $activeTab }}">
            <div>
                <label for="qcNoteTitle" class="mb-1.5 block text-xs font-semibold text-[var(--rs-muted)]">Judul (opsional)</label>
                <input id="qcNoteTitle" name="title" type="text" placeholder="Ide atau ringkasan" class="rs-input">
            </div>
            <div>
                <label for="qcNoteContent" class="mb-1.5 block text-xs font-semibold text-[var(--rs-muted)]">Isi Catatan</label>
                <textarea id="qcNoteContent" name="content" rows="5" required placeholder="Tulis catatan cepat di sini…" class="rs-input"></textarea>
            </div>
            <div>
                <label for="qcNoteTags" class="mb-1.5 block text-xs font-semibold text-[var(--rs-muted)]">Tags</label>
                <input id="qcNoteTags" name="tags" type="text" placeholder="kuliah, ide, trading" class="rs-input">
            </div>
            <button type="submit" data-loading-label="Menyimpan…" class="rs-btn-primary w-full py-2.5">Simpan Catatan</button>
        </form>

        <div class="mt-6 border-t border-[var(--rs-border)] pt-4">
            <a href="{{ route('dashboard', ['tab' => 'input', 'section' => $pageMeta['input_section']]) }}"
               class="rs-btn-ghost w-full justify-between px-3.5 py-2.5 text-xs">
                <span>Buka Input Center Lengkap (11 Form)</span>
                <span class="text-[var(--rs-subtle)]">→</span>
            </a>
        </div>
    </div>
</aside>

<script>
    (function startPrecisionReminderWatcher() {
        const tickEndpoint = @json(route('dashboard.reminders.tick'));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        let nextCheckpoint = @json($nextReminderCheckpoint);
        let timerId = null;

        function scheduleNext(cp) {
            if (timerId) clearTimeout(timerId);
            if (!cp || typeof cp.trigger_in_seconds !== 'number' || cp.trigger_in_seconds > 3600) return;
            if (document.hidden && cp.trigger_in_seconds > 120) return;
            timerId = setTimeout(runTick, Math.min(300, Math.max(1, cp.trigger_in_seconds)) * 1000);
        }

        async function runTick() {
            try {
                const res = await fetch(tickEndpoint, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken } });
                if (!res.ok) return;
                const data = await res.json();
                if (data.notified > 0 && Array.isArray(data.messages)) {
                    window.showToast && window.showToast('Pengingat terkirim: ' + data.messages[0], 'success');
                }
                nextCheckpoint = data.next_checkpoint || null;
                scheduleNext(nextCheckpoint);
            } catch (e) {}
        }

        document.addEventListener('visibilitychange', () => { if (!document.hidden && nextCheckpoint) scheduleNext(nextCheckpoint); });
        if (nextCheckpoint) scheduleNext(nextCheckpoint);
    })();
</script>
@endsection
