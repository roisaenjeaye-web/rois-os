<div class="space-y-6">
    {{-- Budget Control & Anti-Boros --}}
    @php
        $budgetPeriods = [
            'daily' => $budgetUsage['daily'],
            'weekly' => $budgetUsage['weekly'],
            'monthly' => $budgetUsage['monthly'],
        ];
        $budgetSettings = $budgetUsage['settings'];
    @endphp

    <div class="rounded-2xl border border-slate-800 bg-slate-950/60 p-4 space-y-5">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-white">🛡️ Budget Control &amp; Anti-Boros</h2>
                <p class="text-xs text-slate-400">
                    Batas pengeluaran besar mendadak:
                    <span class="font-semibold text-amber-300">Rp {{ number_format($budgetSettings->big_expense_threshold, 0, ',', '.') }}</span> / transaksi
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            @foreach ($budgetPeriods as $period)
                @php
                    $barColor = match ($period['level']) {
                        'exceeded' => 'bg-rose-500',
                        'warning' => 'bg-amber-400',
                        default => 'bg-emerald-500',
                    };
                    $textColor = match ($period['level']) {
                        'exceeded' => 'text-rose-400',
                        'warning' => 'text-amber-300',
                        default => 'text-emerald-400',
                    };
                    $width = min(100, max(0, $period['percentage']));
                @endphp
                <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-200">Limit {{ $period['label'] }}</span>
                        <span class="font-mono font-semibold {{ $textColor }}">{{ $period['percentage'] }}%</span>
                    </div>

                    <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-800">
                        <div class="h-full rounded-full transition-all {{ $barColor }}" style="width: {{ $width }}%"></div>
                    </div>

                    <div class="mt-2 flex items-center justify-between text-xs text-slate-400">
                        <span>Rp {{ number_format($period['spent'], 0, ',', '.') }} / Rp {{ number_format($period['limit'], 0, ',', '.') }}</span>
                        @if ($period['over_by'] > 0)
                            <span class="font-medium text-rose-400">Over Rp {{ number_format($period['over_by'], 0, ',', '.') }}</span>
                        @else
                            <span class="text-slate-300">Sisa Rp {{ number_format($period['remaining'], 0, ',', '.') }}</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <form method="POST" action="{{ route('dashboard.budget.update') }}" class="grid grid-cols-1 gap-3 border-t border-slate-800 pt-4 md:grid-cols-12">
            @csrf
            @method('PUT')

            <div class="md:col-span-2">
                <label class="mb-1 block text-[11px] uppercase tracking-wider text-slate-400">Limit Harian (Rp)</label>
                <input type="number" name="daily_limit" min="1" required value="{{ $budgetSettings->daily_limit }}"
                       class="w-full rounded-xl border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs text-white">
            </div>

            <div class="md:col-span-3">
                <label class="mb-1 block text-[11px] uppercase tracking-wider text-slate-400">Limit Mingguan (Rp)</label>
                <input type="number" name="weekly_limit" min="1" required value="{{ $budgetSettings->weekly_limit }}"
                       class="w-full rounded-xl border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs text-white">
            </div>

            <div class="md:col-span-3">
                <label class="mb-1 block text-[11px] uppercase tracking-wider text-slate-400">Limit Bulanan (Rp)</label>
                <input type="number" name="monthly_limit" min="1" required value="{{ $budgetSettings->monthly_limit }}"
                       class="w-full rounded-xl border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs text-white">
            </div>

            <div class="md:col-span-2">
                <label class="mb-1 block text-[11px] uppercase tracking-wider text-slate-400">Batas Besar (Rp)</label>
                <input type="number" name="big_expense_threshold" min="1" required value="{{ $budgetSettings->big_expense_threshold }}"
                       class="w-full rounded-xl border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs text-white">
            </div>

            <div class="flex items-end md:col-span-2">
                <button type="submit" class="w-full rounded-xl border border-indigo-500/40 bg-indigo-600/80 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-500">
                    Simpan Limit
                </button>
            </div>
        </form>
    </div>

    <div>
        <h2 class="text-base font-semibold text-white">Catat Transaksi Cashflow</h2>
        <form method="POST" action="{{ route('dashboard.cashflows.store') }}" class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-12">
            @csrf
            <select name="type" class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                <option value="expense">Pengeluaran</option>
                <option value="income">Pemasukan</option>
            </select>

            <input type="number" name="amount" min="1" required placeholder="Nominal (Rp)"
                   class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500">

            <input type="text" name="category" required placeholder="Kategori (Makan, Gaji...)"
                   class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500">

            <input type="text" name="notes" placeholder="Catatan opsional..."
                   class="md:col-span-3 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500">

            <input type="datetime-local" name="logged_at" value="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}"
                   class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">

            <button type="submit" class="md:col-span-1 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
                Catat
            </button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-800 text-xs uppercase text-slate-400">
                <tr>
                    <th class="py-3 pr-4">Waktu (WIB)</th>
                    <th class="py-3 pr-4">Tipe</th>
                    <th class="py-3 pr-4">Kategori</th>
                    <th class="py-3 pr-4">Nominal</th>
                    <th class="py-3 pr-4">Catatan</th>
                    <th class="py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/70">
                @forelse ($cashflows as $cashflow)
                    <tr class="hover:bg-slate-800/30">
                        <td class="py-3 pr-4 font-mono text-xs text-slate-400">
                            {{ $cashflow->logged_at->timezone('Asia/Jakarta')->format('Y-m-d H:i') }}
                        </td>
                        <td class="py-3 pr-4">
                            <span class="rounded-lg px-2 py-0.5 text-xs {{ $cashflow->type === 'income' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-rose-500/15 text-rose-300' }}">
                                {{ $cashflow->type }}
                            </span>
                        </td>
                        <td class="py-3 pr-4 text-white">{{ $cashflow->category }}</td>
                        <td class="py-3 pr-4 font-mono font-semibold {{ $cashflow->type === 'income' ? 'text-emerald-400' : 'text-rose-400' }}">
                            {{ $cashflow->type === 'income' ? '+' : '-' }}Rp {{ number_format($cashflow->amount, 0, ',', '.') }}
                        </td>
                        <td class="py-3 pr-4 text-slate-400">{{ $cashflow->notes ?: '-' }}</td>
                        <td class="py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" onclick="toggleRow('edit-cashflow-{{ $cashflow->id }}')"
                                        class="rounded-lg border border-slate-700 px-2.5 py-1 text-xs text-slate-200 hover:bg-slate-800">
                                    ✏️ Edit
                                </button>
                                <form method="POST" action="{{ route('dashboard.cashflows.destroy', $cashflow) }}" onsubmit="return confirm('Hapus transaksi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-500/30 px-2.5 py-1 text-xs text-rose-300 hover:bg-rose-500/20">
                                        🗑️
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <tr id="edit-cashflow-{{ $cashflow->id }}" class="hidden bg-slate-950/70">
                        <td colspan="6" class="p-3">
                            <form method="POST" action="{{ route('dashboard.cashflows.update', $cashflow) }}" class="grid grid-cols-1 gap-2 md:grid-cols-12">
                                @csrf
                                @method('PUT')
                                <select name="type" class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                    <option value="expense" @selected($cashflow->type === 'expense')>expense</option>
                                    <option value="income" @selected($cashflow->type === 'income')>income</option>
                                </select>
                                <input type="number" name="amount" min="1" value="{{ $cashflow->amount }}" required
                                       class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <input type="text" name="category" value="{{ $cashflow->category }}" required
                                       class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <input type="text" name="notes" value="{{ $cashflow->notes }}" placeholder="Catatan..."
                                       class="md:col-span-3 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <input type="datetime-local" name="logged_at" value="{{ $cashflow->logged_at->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') }}" required
                                       class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <button type="submit" class="md:col-span-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-500">
                                    Simpan
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500">Belum ada data cashflow.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
