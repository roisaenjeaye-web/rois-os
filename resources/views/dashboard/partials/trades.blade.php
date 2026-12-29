<div class="space-y-6">
{{-- Interactive 3D Gold Bullion (XAUUSD) Studio --}}
    <div id="goldBullionCard" onmousemove="roisTiltCard && roisTiltCard(event,this)" onmouseleave="this.style.transform=''" class="holo-card-3d rounded-2xl border border-amber-400/30 bg-gradient-to-br from-[#231b0b] via-[#17130d] to-[#0f1118] p-5 shadow-xl">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="gold-float flex h-14 w-20 shrink-0 items-center justify-center rounded-xl border border-amber-300/50 bg-gradient-to-br from-amber-300 via-amber-500 to-yellow-700 text-[#1c1304] shadow-[0_10px_28px_rgba(245,158,11,0.35)]">
                    <span class="font-mono text-xs font-extrabold tracking-widest">XAU</span>
                </div>
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-widest text-amber-300">Gold Spot Pulse &bull; Bulan Ini</div>
                    <div class="font-display mt-0.5 text-2xl font-extrabold {{ ($tradeSummary['month']['pnl'] ?? 0) >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">
                        {{ ($tradeSummary['month']['pnl'] ?? 0) >= 0 ? '+' : '' }}{{ number_format($tradeSummary['month']['pnl'] ?? 0, 2, '.', ',') }}
                    </div>
                    <div class="text-[11px] text-amber-100/75">Win Rate: <strong>{{ $tradeSummary['month']['win_rate'] ?? 0 }}%</strong> &bull; W:{{ $tradeSummary['month']['wins'] ?? 0 }} L:{{ $tradeSummary['month']['losses'] ?? 0 }} BE:{{ $tradeSummary['month']['bes'] ?? 0 }}</div>
                </div>
            </div>
            <svg viewBox="0 0 180 48" class="h-12 w-40 opacity-90">
                <polyline fill="none" stroke="#fbbf24" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="4,38 28,28 52,32 76,18 104,22 132,10 158,15 176,6"/>
                <circle cx="176" cy="6" r="4" fill="#fde68a"/>
            </svg>
        </div>
    </div>
    <script>window.roisTiltCard=window.roisTiltCard||function(e,el){const r=el.getBoundingClientRect();el.style.transform=`perspective(900px) rotateY(${((e.clientX-r.left)/r.width-0.5)*10}deg) rotateX(${-((e.clientY-r.top)/r.height-0.5)*8}deg)`;};</script>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display text-base font-bold text-nova-text">Jurnal Trading ({{ $trades->count() }} Entri)</h2>
            <p class="text-xs text-nova-text2">Performa XAUUSD &amp; evaluasi setup mingguan / bulanan</p>
        </div>
        <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'trades']) }}" class="nv-btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>Catat Trade</span>
        </a>
    </div>

    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
        <div class="nv-subcard p-4">
            <div class="flex items-center justify-between text-xs text-nova-text2">
                <span>PnL Minggu Ini ({{ $tradeSummary['week']['total'] }}x)</span>
                <span class="font-semibold text-nova-green">{{ $tradeSummary['week']['win_rate'] }}% WR</span>
            </div>
            <p class="font-display mt-1.5 text-2xl font-extrabold {{ $tradeSummary['week']['pnl'] >= 0 ? 'text-nova-green' : 'text-nova-red' }}">
                {{ $tradeSummary['week']['pnl'] >= 0 ? '+' : '' }}{{ number_format($tradeSummary['week']['pnl'], 2, '.', ',') }}
            </p>
        </div>

        <div class="nv-subcard p-4">
            <div class="flex items-center justify-between text-xs text-nova-text2">
                <span>PnL Bulan Ini ({{ $tradeSummary['month']['total'] }}x)</span>
                <span class="text-nova-text">W:{{ $tradeSummary['month']['wins'] }} L:{{ $tradeSummary['month']['losses'] }} BE:{{ $tradeSummary['month']['bes'] }}</span>
            </div>
            <p class="font-display mt-1.5 text-2xl font-extrabold {{ $tradeSummary['month']['pnl'] >= 0 ? 'text-nova-green' : 'text-nova-red' }}">
                {{ $tradeSummary['month']['pnl'] >= 0 ? '+' : '' }}{{ number_format($tradeSummary['month']['pnl'], 2, '.', ',') }}
            </p>

            @php
                $mTotal = max(1, $tradeSummary['month']['total']);
                $wPct = round(($tradeSummary['month']['wins'] / $mTotal) * 100);
                $lPct = round(($tradeSummary['month']['losses'] / $mTotal) * 100);
                $bePct = max(0, 100 - $wPct - $lPct);
            @endphp
            @if ($tradeSummary['month']['total'] > 0)
                <div class="mt-3 flex h-1.5 w-full overflow-hidden rounded-full bg-nova-bg2">
                    @if ($wPct > 0)
                        <div class="bg-nova-green" style="width: {{ $wPct }}%"></div>
                    @endif
                    @if ($bePct > 0)
                        <div class="bg-nova-text3" style="width: {{ $bePct }}%"></div>
                    @endif
                    @if ($lPct > 0)
                        <div class="bg-nova-red" style="width: {{ $lPct }}%"></div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-nova-border text-[11px] uppercase tracking-wider text-nova-text3">
                <tr>
                    <th class="py-3 pr-4">Waktu (WIB)</th>
                    <th class="py-3 pr-4">Pair</th>
                    <th class="py-3 pr-4">Result</th>
                    <th class="py-3 pr-4">PnL</th>
                    <th class="py-3 pr-4">Catatan</th>
                    <th class="py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-nova-border/70">
                @forelse ($trades as $trade)
                    <tr class="transition duration-300 hover:bg-nova-bg3/60">
                        <td class="py-3 pr-4 font-mono text-xs text-nova-text2">
                            {{ $trade->traded_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                        </td>
                        <td class="py-3 pr-4 font-display font-bold text-nova-text">{{ $trade->pair }}</td>
                        <td class="py-3 pr-4">
                            <span class="rounded-full border px-2.5 py-0.5 text-[11px] uppercase {{ $trade->result === 'win' ? 'border-nova-green/30 bg-nova-green/10 text-nova-green' : ($trade->result === 'loss' ? 'border-nova-red/30 bg-nova-red/10 text-nova-red' : 'border-nova-border bg-nova-bg3 text-nova-text2') }}">
                                {{ $trade->result }}
                            </span>
                        </td>
                        <td class="py-3 pr-4 font-display font-bold {{ (float) $trade->pnl_amount >= 0 ? 'text-nova-green' : 'text-nova-red' }}">
                            {{ (float) $trade->pnl_amount >= 0 ? '+' : '' }}{{ number_format((float) $trade->pnl_amount, 2, '.', ',') }}
                        </td>
                        <td class="py-3 pr-4 text-nova-text2">{{ $trade->notes ?: '-' }}</td>
                        <td class="py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" onclick="toggleRow('edit-trade-{{ $trade->id }}')" title="Edit"
                                        class="nv-btn-ghost inline-flex h-8 w-8 items-center justify-center">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                                    </svg>
                                </button>
                                <form method="POST" action="{{ route('dashboard.trades.destroy', $trade) }}" data-confirm="Hapus jurnal trade {{ $trade->pair }} ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Hapus"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-nova-red/30 bg-nova-red/10 text-nova-red transition hover:bg-nova-red/20">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6" />
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <tr id="edit-trade-{{ $trade->id }}" class="hidden bg-nova-bg3/50">
                        <td colspan="6" class="p-3">
                            <form method="POST" action="{{ route('dashboard.trades.update', $trade) }}" class="grid grid-cols-1 gap-2 md:grid-cols-12">
                                @csrf
                                @method('PUT')
                                <input type="text" name="pair" value="{{ $trade->pair }}" required class="nv-input md:col-span-2 px-2.5 py-2 text-xs">
                                <select name="result" class="nv-input md:col-span-2 px-2.5 py-2 text-xs">
                                    <option value="win" @selected($trade->result === 'win')>win</option>
                                    <option value="loss" @selected($trade->result === 'loss')>loss</option>
                                    <option value="be" @selected($trade->result === 'be')>be</option>
                                </select>
                                <input type="number" step="0.01" name="pnl_amount" value="{{ $trade->pnl_amount }}" required class="nv-input md:col-span-2 px-2.5 py-2 text-xs">
                                <input type="text" name="notes" value="{{ $trade->notes }}" placeholder="Catatan..." class="nv-input md:col-span-3 px-2.5 py-2 text-xs">
                                <input type="datetime-local" name="traded_at" value="{{ $trade->traded_at->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') }}" required class="nv-input md:col-span-2 px-2.5 py-2 text-xs">
                                <button type="submit" class="rounded-lg bg-nova-green px-3 py-2 text-xs font-semibold text-nova-accent md:col-span-1">
                                    Simpan
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-10 text-center text-xs text-nova-text3">Belum ada jurnal trading tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
