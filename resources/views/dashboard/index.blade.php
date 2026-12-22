@extends('layouts.app')

@section('title', 'Dashboard — rois-os')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    {{-- Header --}}
    <header class="mb-6 flex flex-col gap-4 rounded-2xl border border-slate-800 bg-slate-900/70 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3.5">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-500/20 text-lg font-bold text-indigo-400 ring-1 ring-indigo-500/40">
                R
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-xl font-bold tracking-tight text-white">rois-os</h1>
                    <span class="rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-xs font-medium text-emerald-300 ring-1 ring-emerald-500/30">
                        WIB &bull; Rp0 Serverless
                    </span>
                </div>
                <p class="text-xs text-slate-400">{{ $todayStats['today_label'] }} &bull; {{ $now->format('H:i') }} WIB</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="POST" action="{{ route('dashboard.sync-ics') }}">
                @csrf
                <button
                    type="submit"
                    class="rounded-xl border border-slate-700 bg-slate-800 px-3.5 py-2 text-xs font-medium text-slate-200 transition hover:border-indigo-500/60 hover:bg-slate-700"
                    @if (! $icsConfigured) title="CAMPUS_ICS_URL belum diatur di .env" @endif
                >
                    🔄 Sync Kalender ICS
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2 text-xs font-medium text-rose-300 transition hover:bg-rose-500/20"
                >
                    Logout
                </button>
            </form>
        </div>
    </header>

    {{-- Alerts --}}
    @if (session('success'))
        <div class="mb-5 rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-5 rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Summary Cards --}}
    <section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {{-- Cashflow Summary --}}
        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
            <div class="flex items-center justify-between text-xs text-slate-400">
                <span>Saldo Cashflow</span>
                <span>💰 IDR</span>
            </div>
            <p class="mt-2 text-2xl font-bold {{ $cashflowSummary['balance']['net'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                Rp {{ number_format($cashflowSummary['balance']['net'], 0, ',', '.') }}
            </p>
            <div class="mt-2 space-y-1 text-xs text-slate-400">
                <div class="flex justify-between">
                    <span>Minggu ini:</span>
                    <span class="text-slate-200">
                        +{{ number_format($cashflowSummary['week']['income'], 0, ',', '.') }} /
                        -{{ number_format($cashflowSummary['week']['expense'], 0, ',', '.') }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span>Bulan ini:</span>
                    <span class="text-slate-200">
                        +{{ number_format($cashflowSummary['month']['income'], 0, ',', '.') }} /
                        -{{ number_format($cashflowSummary['month']['expense'], 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Trading Performance --}}
        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
            <div class="flex items-center justify-between text-xs text-slate-400">
                <span>Trading XAUUSD (Bulan Ini)</span>
                <span>📈 {{ $tradeSummary['month']['win_rate'] }}% WR</span>
            </div>
            <p class="mt-2 text-2xl font-bold {{ $tradeSummary['month']['pnl'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                {{ $tradeSummary['month']['pnl'] >= 0 ? '+' : '' }}{{ number_format($tradeSummary['month']['pnl'], 2, '.', ',') }}
            </p>
            <div class="mt-2 space-y-1 text-xs text-slate-400">
                <div class="flex justify-between">
                    <span>Minggu ini ({{ $tradeSummary['week']['total'] }}x):</span>
                    <span class="{{ $tradeSummary['week']['pnl'] >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">
                        {{ $tradeSummary['week']['pnl'] >= 0 ? '+' : '' }}{{ number_format($tradeSummary['week']['pnl'], 2, '.', ',') }}
                        ({{ $tradeSummary['week']['win_rate'] }}% WR)
                    </span>
                </div>
                <div class="flex justify-between">
                    <span>Rekap bulan:</span>
                    <span class="text-slate-200">
                        W:{{ $tradeSummary['month']['wins'] }} L:{{ $tradeSummary['month']['losses'] }} BE:{{ $tradeSummary['month']['bes'] }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Tasks Summary --}}
        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
            <div class="flex items-center justify-between text-xs text-slate-400">
                <span>Tugas Pending</span>
                <span>📝 Deadline</span>
            </div>
            <p class="mt-2 text-2xl font-bold text-white">{{ $todayStats['pending_tasks'] }}</p>
            <div class="mt-2 space-y-1 text-xs text-slate-400">
                <div class="flex justify-between">
                    <span>Jatuh tempo &le; H-3:</span>
                    <span class="font-medium {{ $todayStats['urgent_tasks'] > 0 ? 'text-amber-300' : 'text-emerald-300' }}">
                        {{ $todayStats['urgent_tasks'] }} tugas
                    </span>
                </div>
                <div class="flex justify-between">
                    <span>Total tercatat:</span>
                    <span class="text-slate-200">{{ $tasks->count() }} tugas</span>
                </div>
            </div>
        </div>

        {{-- Today Agenda --}}
        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
            <div class="flex items-center justify-between text-xs text-slate-400">
                <span>Agenda Hari Ini</span>
                <span>🐟 📚</span>
            </div>
            <p class="mt-2 text-2xl font-bold text-indigo-400">
                {{ $todayStats['classes_today'] }} Kuliah &bull; {{ $todayStats['betta_due_today'] }} Cupang
            </p>
            <div class="mt-2 space-y-1 text-xs text-slate-400">
                <div class="flex justify-between">
                    <span>Catatan Second Brain:</span>
                    <span class="text-slate-200">{{ $notes->count() }} catatan</span>
                </div>
                <div class="flex justify-between">
                    <span>Timezone Server:</span>
                    <span class="text-slate-200">{{ config('app.timezone') }}</span>
                </div>
            </div>
        </div>
    </section>

    {{-- Tab Navigation --}}
    @php
        $tabs = [
            'tasks' => ['label' => 'Tugas', 'icon' => '📝', 'count' => $tasks->where('status', 'pending')->count()],
            'schedules' => ['label' => 'Jadwal Kuliah', 'icon' => '📚', 'count' => $schedules->where('is_active', true)->count()],
            'betta' => ['label' => 'Cupang', 'icon' => '🐟', 'count' => $todayStats['betta_due_today']],
            'calendar' => ['label' => 'Kalender', 'icon' => '📅', 'count' => $todayStats['pending_tasks'] + $todayStats['classes_today'] + $todayStats['betta_due_today']],
            'cashflows' => ['label' => 'Cashflow', 'icon' => '💰', 'count' => $cashflows->count()],
            'trades' => ['label' => 'Jurnal Trading', 'icon' => '📈', 'count' => $trades->count()],
            'notes' => ['label' => 'Catatan Cepat', 'icon' => '🧠', 'count' => $notes->count()],
        ];
    @endphp

    <nav class="mb-6 flex flex-wrap gap-2 border-b border-slate-800 pb-3">
        @foreach ($tabs as $key => $tab)
            <a
                href="{{ route('dashboard', ['tab' => $key]) }}"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-medium transition {{ $activeTab === $key ? 'bg-indigo-600 text-white shadow' : 'bg-slate-900 text-slate-300 hover:bg-slate-800' }}"
            >
                <span>{{ $tab['icon'] }}</span>
                <span>{{ $tab['label'] }}</span>
                <span class="rounded-full px-2 py-0.5 text-xs {{ $activeTab === $key ? 'bg-indigo-500/50 text-white' : 'bg-slate-800 text-slate-400' }}">
                    {{ $tab['count'] }}
                </span>
            </a>
        @endforeach
    </nav>

    {{-- Active Tab Panel --}}
    <main class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
        @include("dashboard.partials.{$activeTab}")
    </main>
</div>
@endsection
