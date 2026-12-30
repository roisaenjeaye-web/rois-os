<div class="space-y-6">
{{-- Interactive 60fps Canvas Fine-Art Betta Aquarium --}}
    @php $dueBettaCount = (int) ($todayStats['betta_due_today'] ?? 0); $aqClean = $dueBettaCount === 0; @endphp
    <div id="bettaAquariumStage" class="rs-cinema-sheen relative cursor-pointer select-none overflow-hidden rounded-2xl border {{ $aqClean ? 'border-[var(--rs-ok-border)]' : 'border-[var(--rs-warn-border)]' }} bg-[#070b10]" style="min-height:220px;">
        <img src="/media/studio-betta.jpg" alt="Fine-art Betta Studio" class="rs-media-bg opacity-70">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#080a0f]/88 via-[#080a0f]/45 to-[#080a0f]/25"></div>
        <canvas id="bettaWaterCanvas" class="pointer-events-none absolute inset-0 z-[5] h-full w-full" aria-hidden="true"></canvas>

        <div class="relative z-10 flex h-full min-h-[220px] flex-col justify-between p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <span class="rs-pill {{ $aqClean ? 'rs-pill-ok' : 'rs-pill-warn' }} backdrop-blur">
                        {{ $aqClean ? '● Air Jernih & Aman' : '● ' . $dueBettaCount . ' Tank Perlu Dirawat' }}
                    </span>
                    <h3 class="mt-2.5 text-lg font-bold tracking-tight text-white">Interactive Betta Aquarium</h3>
                    <p class="mt-0.5 text-xs text-slate-300/85">Tap atau klik kaca untuk efek riak air &amp; jatuhkan pakan virtual.</p>
                </div>
                <span id="bettaFeedCounter" class="rs-mono rounded-lg border border-white/15 bg-black/45 px-2.5 py-1 text-[11px] font-semibold text-sky-200 backdrop-blur">Tap Kaca</span>
            </div>
            <div class="flex items-center justify-between text-[11px] text-slate-300/75">
                <span class="rs-mono">LIVE WATER SIM · 60FPS</span>
                <span>{{ $bettaSchedules->where('is_active', true)->count() }} tank aktif dipantau</span>
            </div>
        </div>
    </div>
    <script>
    (function initBettaAquarium() {
        const stage = document.getElementById('bettaAquariumStage');
        const canvas = document.getElementById('bettaWaterCanvas');
        const badge = document.getElementById('bettaFeedCounter');
        if (!stage || !canvas) return;
        const ctx = canvas.getContext('2d');
        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let w = 600, h = 220, dpr = 1, taps = 0;

        function resize() {
            dpr = Math.min(window.devicePixelRatio || 1, 2);
            const r = stage.getBoundingClientRect();
            w = Math.max(200, Math.round(r.width));
            h = Math.max(180, Math.round(r.height));
            canvas.width = Math.round(w * dpr);
            canvas.height = Math.round(h * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }
        resize();
        window.addEventListener('resize', resize, { passive: true });

        const bubbles = Array.from({ length: 24 }, (_, i) => ({
            x: ((i * 73) % 100) / 100,
            y: Math.random(),
            r: 1.4 + (i % 4) * 0.9,
            vy: 0.0014 + (i % 5) * 0.00045,
            sway: Math.random() * Math.PI * 2
        }));
        const ripples = [];
        const pellets = [];

        window.bettaTapRipple = function(e) {
            const r = stage.getBoundingClientRect();
            const x = e.clientX - r.left, y = e.clientY - r.top;
            ripples.push({ x, y, r: 6, maxR: 72, a: 0.92 }, { x, y, r: 2, maxR: 46, a: 0.65 });
            for (let i = 0; i < 4; i++) {
                pellets.push({
                    x: x + (Math.random() - 0.5) * 26,
                    y: y + (Math.random() - 0.5) * 10,
                    vx: (Math.random() - 0.5) * 0.45,
                    vy: 0.45 + Math.random() * 0.55,
                    a: 1,
                    r: 2.1 + Math.random() * 1.1
                });
            }
            taps++;
            if (badge) badge.textContent = `Pakan +${taps} ✓`;
        };
        stage.addEventListener('click', window.bettaTapRipple);

        function draw(t) {
            ctx.clearRect(0, 0, w, h);

            // Subtle underwater caustic light rays
            for (let i = 0; i < 3; i++) {
                const rx = w * (0.28 + i * 0.25) + Math.sin(t * 0.0005 + i) * 24;
                const g = ctx.createLinearGradient(rx, 0, rx - 40, h);
                g.addColorStop(0, 'rgba(132, 180, 255, 0.08)');
                g.addColorStop(1, 'rgba(132, 180, 255, 0)');
                ctx.fillStyle = g;
                ctx.beginPath();
                ctx.moveTo(rx - 22, 0); ctx.lineTo(rx + 28, 0);
                ctx.lineTo(rx - 15, h); ctx.lineTo(rx - 75, h);
                ctx.closePath(); ctx.fill();
            }

            // Rising swaying micro-bubbles
            for (const b of bubbles) {
                if (!reduced) {
                    b.y -= b.vy;
                    if (b.y < -0.05) { b.y = 1.05; b.x = Math.random(); }
                }
                const bx = b.x * w + Math.sin(t * 0.002 + b.sway) * 7;
                const by = b.y * h;
                ctx.beginPath();
                ctx.arc(bx, by, b.r, 0, Math.PI * 2);
                ctx.strokeStyle = 'rgba(186, 230, 253, 0.48)';
                ctx.lineWidth = 1;
                ctx.stroke();
                ctx.fillStyle = 'rgba(224, 242, 254, 0.25)';
                ctx.fill();
            }

            // Expanding concentric water ripples
            for (let i = ripples.length - 1; i >= 0; i--) {
                const rp = ripples[i];
                rp.r += 1.9;
                rp.a *= 0.94;
                if (rp.a < 0.03 || rp.r > rp.maxR) { ripples.splice(i, 1); continue; }
                ctx.beginPath();
                ctx.arc(rp.x, rp.y, rp.r, 0, Math.PI * 2);
                ctx.strokeStyle = `rgba(147, 197, 253, ${rp.a.toFixed(2)})`;
                ctx.lineWidth = 1.6;
                ctx.stroke();
            }

            // Floating champagne food pellets
            for (let i = pellets.length - 1; i >= 0; i--) {
                const pl = pellets[i];
                pl.x += pl.vx + Math.sin(t * 0.006 + i) * 0.18;
                pl.y += pl.vy;
                pl.vy *= 0.985;
                pl.a -= 0.009;
                if (pl.a <= 0.02 || pl.y > h) { pellets.splice(i, 1); continue; }
                ctx.beginPath();
                ctx.arc(pl.x, pl.y, pl.r, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(212, 168, 83, ${pl.a.toFixed(2)})`;
                ctx.fill();
            }
        }

        draw(performance.now());
        if (!reduced) {
            (function loop(now) {
                if (!document.hidden && canvas.isConnected) draw(now);
                requestAnimationFrame(loop);
            })(performance.now());
        }
    })();
    </script>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display text-base font-bold text-nova-text">Jadwal Perawatan Cupang ({{ $bettaSchedules->where('is_active', true)->count() }} Tank Aktif)</h2>
            <p class="text-xs text-nova-text2">Pantau ganti air, puasa, karantina, &amp; panen jentik harian</p>
        </div>
        <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'betta']) }}" class="rs-btn-ghost inline-flex items-center gap-1.5 px-3.5 py-2 text-xs">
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
