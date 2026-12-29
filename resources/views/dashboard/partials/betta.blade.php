<div class="space-y-6">
{{-- Interactive Animated Rimless Betta Aquarium --}}
    @php $dueBettaCount = (int) ($todayStats['betta_due_today'] ?? 0); $aqClean = $dueBettaCount === 0; @endphp
    <div id="bettaAquariumStage" onclick="bettaTapRipple(event,this)" class="relative cursor-pointer overflow-hidden rounded-2xl border p-5 transition {{ $aqClean ? 'border-emerald-500/30 bg-gradient-to-b from-[#071b24] via-[#09242d] to-[#07131a]' : 'border-amber-500/35 bg-gradient-to-b from-[#1f190c] via-[#261e0f] to-[#12100a]' }}" style="min-height:178px;">
        <div class="relative z-10 flex flex-wrap items-start justify-between gap-2">
            <div>
                <span class="rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $aqClean ? 'border-emerald-400/40 bg-emerald-500/15 text-emerald-300' : 'border-amber-400/40 bg-amber-500/15 text-amber-300' }}">
                    {{ $aqClean ? '● Air Jernih & Aman' : '● ' . $dueBettaCount . ' Tank Perlu Dirawat' }}
                </span>
                <h3 class="font-display mt-2 text-base font-bold text-white">Interactive Betta Aquarium</h3>
                <p class="text-[11px] text-slate-300/80">Tap kaca untuk efek riak air &amp; beri makan virtual ✨</p>
            </div>
            <span class="rounded-xl border border-white/10 bg-white/5 px-2.5 py-1 text-[11px] font-semibold text-white">Tap Kaca</span>
        </div>
        <svg viewBox="0 0 600 110" class="pointer-events-none absolute inset-x-0 bottom-0 h-28 w-full" preserveAspectRatio="xMidYMax slice">
            <g class="aq-plant" fill="none" stroke="{{ $aqClean ? '#10b981' : '#84cc16' }}" stroke-width="5" stroke-linecap="round" opacity="0.5">
                <path d="M40 110 Q32 76 48 44"/><path d="M64 110 Q74 72 56 36"/>
                <path d="M530 110 Q522 76 540 42"/><path d="M558 110 Q568 74 548 38"/>
            </g>
            <g fill="#a5f3fc">
                <circle class="aq-bubble" cx="95" cy="108" r="3" style="animation-delay:0s"/>
                <circle class="aq-bubble" cx="115" cy="108" r="2" style="animation-delay:1.4s"/>
                <circle class="aq-bubble" cx="485" cy="108" r="3.5" style="animation-delay:0.8s"/>
                <circle class="aq-bubble" cx="505" cy="108" r="2.2" style="animation-delay:2.1s"/>
            </g>
            <g transform="translate(235,34)"><g class="betta-fish-anim">
                <path class="betta-tail-anim" d="M36 22 Q72 2 84 22 Q76 46 36 32 Z" fill="url(#bTail)" opacity="0.9"/>
                <defs><linearGradient id="bTail" x1="0%" y1="0%" x2="100%" y2="0%"><stop offset="0%" stop-color="#6366f1"/><stop offset="100%" stop-color="#ec4899"/></linearGradient></defs>
                <ellipse cx="26" cy="26" rx="18" ry="10" fill="#4f46e5"/>
                <path d="M18 18 Q28 4 42 16" fill="#818cf8" opacity="0.85"/>
                <path d="M18 34 Q28 46 40 34" fill="#ec4899" opacity="0.75"/>
                <circle cx="14" cy="24" r="2" fill="#ffffff"/><circle cx="13.5" cy="24" r="1" fill="#09090b"/>
            </g>
                </g></svg>
    </div>
    <script>
    window.bettaTapRipple = function(e, el) {
        const r = el.getBoundingClientRect();
        const dot = document.createElement('span');
        dot.className = 'aq-ripple';
        dot.style.cssText = 'position:absolute;width:44px;height:44px;border-radius:999px;border:2px solid rgba(165,243,252,0.85);left:'+(e.clientX-r.left-22)+'px;top:'+(e.clientY-r.top-22)+'px;';
        el.appendChild(dot);
        setTimeout(() => dot.remove(), 900);
    };
    </script>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display text-base font-bold text-nova-text">Jadwal Perawatan Cupang ({{ $bettaSchedules->where('is_active', true)->count() }} Tank Aktif)</h2>
            <p class="text-xs text-nova-text2">Pantau ganti air, puasa, karantina, &amp; panen jentik harian</p>
        </div>
        <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'betta']) }}" class="nv-btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>Tambah Jadwal Tank</span>
        </a>
    </div>

    @if ($bettaSchedules->isEmpty())
        <div class="rounded-2xl border border-dashed border-nova-border py-12 text-center">
            <div class="mx-auto flex max-w-xs flex-col items-center gap-2 text-nova-text3">
                <svg class="h-8 w-8 opacity-60" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z" />
                </svg>
                <p class="text-xs">Belum ada jadwal perawatan cupang.</p>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($bettaSchedules as $betta)
                @php
                    $isDue = $betta->isDueOn($now);
                    $isDoneToday = $betta->isDoneToday($now);
                @endphp
                <div class="nv-subcard flex flex-col justify-between p-4">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="font-display text-base font-bold text-nova-text">{{ $betta->tank_name }}</h3>
                                <p class="mt-0.5 text-xs font-medium text-nova-sky2">
                                    {{ $betta->activityLabel() }} &bull;
                                    <span class="text-nova-text2">
                                        {{ $betta->schedule_type === 'interval' ? "Setiap {$betta->schedule_value} hari" : 'Tiap '.ucfirst($betta->schedule_value) }}
                                    </span>
                                </p>
                            </div>

                            @if (! $betta->is_active)
                                <span class="rounded-full border border-nova-border bg-nova-bg2 px-2.5 py-0.5 text-[11px] text-nova-text3">Nonaktif</span>
                            @elseif ($isDoneToday)
                                <span class="rounded-full border border-nova-green/30 bg-nova-green/10 px-2.5 py-0.5 text-[11px] font-medium text-nova-green">Sudah Hari Ini</span>
                            @elseif ($isDue)
                                <span class="rounded-full border border-nova-amber/35 bg-nova-amber/10 px-2.5 py-0.5 text-[11px] font-semibold text-nova-amber">Jatuh Tempo</span>
                            @else
                                <span class="rounded-full border border-nova-sky/30 bg-nova-sky/10 px-2.5 py-0.5 text-[11px] text-nova-sky2">Terjadwal</span>
                            @endif
                        </div>

                        <p class="mt-2.5 font-mono text-[11px] text-nova-text3">
                            Terakhir: {{ $betta->last_done_at ? $betta->last_done_at->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB' : 'Belum pernah' }}
                        </p>
                        @if ($betta->notes)
                            <p class="mt-1.5 text-xs text-nova-text2">{{ $betta->notes }}</p>
                        @endif
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-nova-border pt-3">
                        <form method="POST" action="{{ route('dashboard.betta.done', $betta) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-nova-green/40 bg-nova-green/10 px-3 py-1.5 text-xs font-semibold text-nova-green transition hover:bg-nova-green/20">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                                <span>Sudah</span>
                            </button>
                        </form>

                        <div class="flex items-center gap-1.5">
                            <form method="POST" action="{{ route('dashboard.betta.toggle', $betta) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="nv-btn-ghost px-2.5 py-1.5 text-[11px]">
                                    {{ $betta->is_active ? 'Pause' : 'Aktifkan' }}
                                </button>
                            </form>
                            <button type="button" onclick="toggleRow('edit-betta-{{ $betta->id }}')" title="Edit Tank"
                                    class="nv-btn-ghost inline-flex h-8 w-8 items-center justify-center">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                                </svg>
                            </button>
                            <form method="POST" action="{{ route('dashboard.betta.destroy', $betta) }}" data-confirm="Hapus jadwal tank {{ $betta->tank_name }}?">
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
                    </div>

                    <form id="edit-betta-{{ $betta->id }}" method="POST" action="{{ route('dashboard.betta.update', $betta) }}" class="mt-3 hidden grid grid-cols-1 gap-2 border-t border-nova-border pt-3 sm:grid-cols-2">
                        @csrf
                        @method('PUT')
                        <input type="text" name="tank_name" value="{{ $betta->tank_name }}" required class="nv-input px-2.5 py-1.5 text-xs">
                        <select name="activity" class="nv-input px-2.5 py-1.5 text-xs">
                            @foreach (\App\Models\BettaSchedule::ACTIVITIES as $key => $label)
                                <option value="{{ $key }}" @selected($betta->activity === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <select name="schedule_type" class="nv-input px-2.5 py-1.5 text-xs">
                            <option value="interval" @selected($betta->schedule_type === 'interval')>Interval (Hari)</option>
                            <option value="weekly" @selected($betta->schedule_type === 'weekly')>Mingguan (Hari)</option>
                        </select>
                        <input type="text" name="schedule_value" value="{{ $betta->schedule_value }}" required class="nv-input px-2.5 py-1.5 text-xs">
                        <input type="text" name="notes" value="{{ $betta->notes }}" placeholder="Catatan..." class="nv-input sm:col-span-2 px-2.5 py-1.5 text-xs">
                        <input type="hidden" name="is_active" value="{{ $betta->is_active ? '1' : '0' }}">
                        <button type="submit" class="sm:col-span-2 rounded-lg bg-nova-green px-3 py-1.5 text-xs font-semibold text-nova-accent">
                            Simpan Perubahan
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</div>
