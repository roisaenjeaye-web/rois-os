<div class="space-y-6">
    <div>
        <h2 class="text-base font-semibold text-white">Catat Jurnal Trading</h2>
        <form method="POST" action="{{ route('dashboard.trades.store') }}" class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-12">
            @csrf
            <input type="text" name="pair" value="XAUUSD" placeholder="Pair (XAUUSD)"
                   class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm uppercase text-white">

            <select name="result" class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                <option value="win">WIN</option>
                <option value="loss">LOSS</option>
                <option value="be">BE</option>
            </select>

            <input type="number" step="0.01" name="pnl_amount" required placeholder="PnL (mis: 45.50)"
                   class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500">

            <input type="text" name="notes" placeholder="Setup / evaluasi..."
                   class="md:col-span-3 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500">

            <input type="datetime-local" name="traded_at" value="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}"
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
                    <th class="py-3 pr-4">Pair</th>
                    <th class="py-3 pr-4">Result</th>
                    <th class="py-3 pr-4">PnL</th>
                    <th class="py-3 pr-4">Catatan</th>
                    <th class="py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/70">
                @forelse ($trades as $trade)
                    <tr class="hover:bg-slate-800/30">
                        <td class="py-3 pr-4 font-mono text-xs text-slate-400">
                            {{ $trade->traded_at->timezone('Asia/Jakarta')->format('Y-m-d H:i') }}
                        </td>
                        <td class="py-3 pr-4 font-semibold text-white">{{ $trade->pair }}</td>
                        <td class="py-3 pr-4">
                            <span class="rounded-lg px-2 py-0.5 text-xs uppercase {{ $trade->result === 'win' ? 'bg-emerald-500/15 text-emerald-300' : ($trade->result === 'loss' ? 'bg-rose-500/15 text-rose-300' : 'bg-slate-800 text-slate-300') }}">
                                {{ $trade->result }}
                            </span>
                        </td>
                        <td class="py-3 pr-4 font-mono font-semibold {{ (float) $trade->pnl_amount >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                            {{ (float) $trade->pnl_amount >= 0 ? '+' : '' }}{{ number_format((float) $trade->pnl_amount, 2, '.', ',') }}
                        </td>
                        <td class="py-3 pr-4 text-slate-400">{{ $trade->notes ?: '-' }}</td>
                        <td class="py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" onclick="toggleRow('edit-trade-{{ $trade->id }}')"
                                        class="rounded-lg border border-slate-700 px-2.5 py-1 text-xs text-slate-200 hover:bg-slate-800">
                                    ✏️ Edit
                                </button>
                                <form method="POST" action="{{ route('dashboard.trades.destroy', $trade) }}" onsubmit="return confirm('Hapus jurnal trade ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-500/30 px-2.5 py-1 text-xs text-rose-300 hover:bg-rose-500/20">
                                        🗑️
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <tr id="edit-trade-{{ $trade->id }}" class="hidden bg-slate-950/70">
                        <td colspan="6" class="p-3">
                            <form method="POST" action="{{ route('dashboard.trades.update', $trade) }}" class="grid grid-cols-1 gap-2 md:grid-cols-12">
                                @csrf
                                @method('PUT')
                                <input type="text" name="pair" value="{{ $trade->pair }}" required
                                       class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <select name="result" class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                    <option value="win" @selected($trade->result === 'win')>win</option>
                                    <option value="loss" @selected($trade->result === 'loss')>loss</option>
                                    <option value="be" @selected($trade->result === 'be')>be</option>
                                </select>
                                <input type="number" step="0.01" name="pnl_amount" value="{{ $trade->pnl_amount }}" required
                                       class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <input type="text" name="notes" value="{{ $trade->notes }}" placeholder="Catatan..."
                                       class="md:col-span-3 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <input type="datetime-local" name="traded_at" value="{{ $trade->traded_at->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') }}" required
                                       class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <button type="submit" class="md:col-span-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-500">
                                    Simpan
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500">Belum ada jurnal trading.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
