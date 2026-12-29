<div class="space-y-6">
{{-- Interactive Orbital + WebGL 3D Goals Studio --}}
    @php
        $gFinPct = ($goalsSummary['finance_target'] ?? 0) > 0 ? min(100, round((($goalsSummary['finance_current'] ?? 0) / $goalsSummary['finance_target']) * 100, 1)) : 0;
        $gActive = (int) ($goalsSummary['active_count'] ?? 0);
        $gDone = (int) ($goalsSummary['completed_count'] ?? 0);
    @endphp
    <div id="orbitalGoalsViz" data-3d-scope class="rs-card rs-spotlight flex flex-wrap items-center justify-between gap-6 p-5">
        <div class="flex items-center gap-5">
            <svg viewBox="0 0 180 180" class="h-28 w-28 shrink-0" aria-hidden="true">
                <circle cx="90" cy="90" r="76" fill="none" stroke="var(--rs-border-strong)" stroke-width="1.5" stroke-dasharray="4 6"/>
                <circle cx="90" cy="90" r="56" fill="none" stroke="var(--rs-surface-3)" stroke-width="7"/>
                <circle cx="90" cy="90" r="56" fill="none" stroke="var(--rs-ok)" stroke-width="7" stroke-linecap="round" stroke-dasharray="{{ round(351.85 * $gFinPct / 100, 1) }} 352" transform="rotate(-90 90 90)"/>
                <g class="orbit-ring-spin"><circle cx="90" cy="14" r="4.5" fill="var(--rs-signal)"/></g>
                <g class="orbit-ring-spin-rev"><circle cx="90" cy="166" r="3.5" fill="var(--rs-brass)"/></g>
                <text x="90" y="88" text-anchor="middle" fill="var(--rs-ink)" font-size="22" font-weight="800" font-family="JetBrains Mono, monospace">{{ $gFinPct }}%</text>
                <text x="90" y="106" text-anchor="middle" fill="var(--rs-muted)" font-size="9.5" font-weight="700" letter-spacing="1.2">FINANCE</text>
            </svg>
            <div>
                <span class="rs-pill rs-pill-brass rs-mono">ORBITAL TRACKER</span>
                <h3 class="mt-2 text-lg font-bold text-[var(--rs-ink)]">Fokus &amp; Pencapaian</h3>
                <p class="mt-1 text-xs text-[var(--rs-muted)]"><strong class="text-[var(--rs-ink)]">{{ $gActive }}</strong> goal aktif · <strong class="text-[var(--rs-ok)]">{{ $gDone }}</strong> goal selesai</p>
            </div>
        </div>
        <div class="hidden sm:block rs-canvas-stage h-24 w-28">
            <canvas id="goalsWebgl3d" data-rois-webgl data-shape="liquid" data-mood="deep" aria-label="Model 3D Liquid Sphere Goals"></canvas>
        </div>
    </div>

    {{-- Goals Summary --}}
    @php
        $financePct = $goalsSummary['finance_target'] > 0
            ? min(100, round(($goalsSummary['finance_current'] / $goalsSummary['finance_target']) * 100, 1))
            : 0;
    @endphp

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="nv-subcard p-4">
            <div class="flex items-center justify-between text-xs text-nova-text2">
                <span>Goals Uang (Nabung &amp; Investasi)</span>
                <span class="font-display font-bold text-nova-green">{{ $financePct }}%</span>
            </div>
            <p class="font-display mt-2 text-2xl font-extrabold text-nova-text">
                Rp {{ number_format($goalsSummary['finance_current'], 0, ',', '.') }}
                <span class="text-sm font-normal text-nova-text2">/ Rp {{ number_format($goalsSummary['finance_target'], 0, ',', '.') }}</span>
            </p>
            <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-nova-bg2">
                <div class="nv-bar-fill h-full rounded-full bg-nova-green" style="width: 0%" data-bar-width="{{ $financePct }}%"></div>
            </div>
        </div>

        <div class="nv-subcard p-4">
            <div class="flex items-center justify-between text-xs text-nova-text2">
                <span>Goals Ilmu &amp; Skill</span>
                <span class="rounded-full border border-nova-sky/30 bg-nova-sky/10 px-2.5 py-0.5 text-[11px] font-medium text-nova-sky2">
                    {{ $goalsSummary['knowledge_completed'] }} selesai
                </span>
            </div>
            <p class="font-display mt-2 text-2xl font-extrabold text-nova-sky">
                {{ $goalsSummary['knowledge_active'] }} Goal Ilmu Aktif
            </p>
            <p class="mt-2 text-xs text-nova-text2">
                Total semua goal tercapai: <strong class="text-nova-green">{{ $goalsSummary['completed_count'] }}</strong>
            </p>
        </div>
    </div>

    {{-- Clean Header & Action Controls --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display text-base font-bold text-nova-text">Target Keuangan &amp; Ilmu ({{ $goalsSummary['active_count'] }} Aktif)</h2>
            <p class="text-xs text-nova-text2">Pantau progres tabungan, investasi, &amp; skill pribadi</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="toggleRow('aiCoachBox')" class="nv-btn-ghost inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-medium">
                <span>AI Coach</span>
                <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $aiConfigured ? 'bg-nova-green/15 text-nova-green' : 'bg-nova-amber/15 text-nova-amber' }}">
                    {{ $aiConfigured ? 'Ready' : 'Off' }}
                </span>
            </button>
            <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'goals']) }}" class="rs-btn-ghost px-3.5 py-2 text-xs">
                + Buat Goal / Progres
            </a>
        </div>
    </div>

    {{-- DeepSeek AI Coach Card (Collapsible so Goals view stays clean) --}}
    <div id="aiCoachBox" class="nv-subcard {{ session('ai_reply') ? '' : 'hidden' }} p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-display text-base font-bold text-nova-text">DeepSeek AI Coach (Terintegrasi Live Data)</h3>
                <p class="text-xs text-nova-text2">
                    Membaca ringkasan saldo, budget, goals uang/ilmu, tugas, absensi, workout/game, &amp; Kingdom Jockey secara real-time.
                </p>
            </div>
            <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $aiConfigured ? 'border-nova-green/30 bg-nova-green/10 text-nova-green' : 'border-nova-amber/30 bg-nova-amber/10 text-nova-amber' }}">
                {{ $aiConfigured ? '● DeepSeek Ready' : 'Token Belum Diisi' }}
            </span>
        </div>

        <form method="POST" action="{{ route('dashboard.ai-coach') }}" class="mt-3 flex flex-col gap-2.5 sm:flex-row">
            @csrf
            <input
                type="text"
                name="question"
                required
                value="{{ session('ai_question', '') }}"
                placeholder="Contoh: Evaluasi budget, goals tabungan, & progres belajar minggu ini..."
                class="nv-input flex-1 px-3.5 py-2.5 text-sm"
            >
            <button type="submit" class="nv-btn-primary px-5 py-2.5 text-sm">
                Tanya DeepSeek
            </button>
        </form>

        @if (session('ai_reply'))
            <div class="mt-4 rounded-xl border border-nova-sky/30 bg-nova-bg p-4 text-sm leading-relaxed text-nova-text">
                <p class="mb-1 text-[11px] font-semibold uppercase tracking-wider text-nova-sky2">Respons DeepSeek AI Coach</p>
                <div class="whitespace-pre-line text-nova-text">{{ session('ai_reply') }}</div>
            </div>
        @endif
    </div>

    {{-- Goals List --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        @forelse ($goals as $goal)
            @php
                $pct = $goal->progressPercentage();
                $isDone = $goal->status === 'completed';
                $barColor = $isDone ? 'var(--green)' : ($goal->category === 'finance' ? 'var(--sky)' : 'var(--sky2)');
            @endphp
            <div class="nv-subcard p-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $goal->category === 'finance' ? 'border-nova-green/30 bg-nova-green/10 text-nova-green' : 'border-nova-sky/30 bg-nova-sky/10 text-nova-sky2' }}">
                            {{ $goal->category === 'finance' ? 'Uang / Invest' : 'Ilmu / Skill' }}
                        </span>
                        <h3 class="font-display mt-2 text-base font-bold text-nova-text">
                            {{ $goal->title }}
                        </h3>
                        @if ($goal->target_date)
                            <p class="text-xs text-nova-text3">Target tanggal: {{ $goal->target_date->format('d M Y') }}</p>
                        @endif
                    </div>

                    <span class="font-display text-lg font-extrabold {{ $isDone ? 'text-nova-green' : 'text-nova-sky' }}">
                        {{ $pct }}%
                    </span>
                </div>

                <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-nova-bg">
                    <div class="nv-bar-fill h-full rounded-full" style="width: 0%; background: {{ $barColor }}" data-bar-width="{{ $pct }}%"></div>
                </div>

                <div class="mt-2.5 flex items-center justify-between text-xs text-nova-text2">
                    <span>{{ $goal->formatValue($goal->current_value) }} / {{ $goal->formatValue($goal->target_value) }}</span>
                    <span>Sisa: {{ $goal->formatValue($goal->remainingValue()) }}</span>
                </div>

                @if ($goal->notes)
                    <p class="mt-2 text-xs text-nova-text2">{{ $goal->notes }}</p>
                @endif

                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-nova-border pt-3">
                    <button type="button" onclick="toggleRow('prog-goal-{{ $goal->id }}')" class="rounded-lg border border-nova-green/40 bg-nova-green/10 px-3 py-1.5 text-xs font-semibold text-nova-green transition hover:bg-nova-green/20">
                        + Update Progres
                    </button>

                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="toggleRow('edit-goal-{{ $goal->id }}')" title="Edit Goal"
                                class="nv-btn-ghost inline-flex h-8 w-8 items-center justify-center">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                            </svg>
                        </button>
                        <form method="POST" action="{{ route('dashboard.goals.destroy', $goal) }}" data-confirm="Hapus goal {{ $goal->title }}?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="Hapus Goal"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-nova-red/30 bg-nova-red/10 text-nova-red transition hover:bg-nova-red/20">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="3 6 5 6 21 6" />
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>

                <form id="prog-goal-{{ $goal->id }}" method="POST" action="{{ route('dashboard.goals.progress', $goal) }}" class="mt-3 hidden flex items-center gap-2 border-t border-nova-border pt-3">
                    @csrf
                    @method('PATCH')
                    <input type="number" name="delta" min="1" required placeholder="Tambah progres (+ {{ $goal->unit }})"
                           class="nv-input flex-1 px-3 py-1.5 text-xs">
                    <button type="submit" class="rounded-lg bg-nova-green px-3 py-1.5 text-xs font-semibold text-nova-accent">
                        Simpan Progres
                    </button>
                </form>

                <form id="edit-goal-{{ $goal->id }}" method="POST" action="{{ route('dashboard.goals.update', $goal) }}" class="mt-3 hidden grid grid-cols-1 gap-2 border-t border-nova-border pt-3 sm:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <select name="category" class="nv-input px-2.5 py-1.5 text-xs">
                        <option value="finance" @selected($goal->category === 'finance')>finance</option>
                        <option value="knowledge" @selected($goal->category === 'knowledge')>knowledge</option>
                    </select>
                    <input type="text" name="title" value="{{ $goal->title }}" required class="nv-input px-2.5 py-1.5 text-xs">
                    <input type="number" name="current_value" min="0" value="{{ $goal->current_value }}" required class="nv-input px-2.5 py-1.5 text-xs">
                    <input type="number" name="target_value" min="1" value="{{ $goal->target_value }}" required class="nv-input px-2.5 py-1.5 text-xs">
                    <input type="text" name="unit" value="{{ $goal->unit }}" required class="nv-input px-2.5 py-1.5 text-xs">
                    <select name="status" class="nv-input px-2.5 py-1.5 text-xs">
                        <option value="active" @selected($goal->status === 'active')>active</option>
                        <option value="completed" @selected($goal->status === 'completed')>completed</option>
                    </select>
                    <input type="date" name="target_date" value="{{ $goal->target_date?->format('Y-m-d') }}" class="nv-input px-2.5 py-1.5 text-xs">
                    <input type="text" name="notes" value="{{ $goal->notes }}" placeholder="Catatan..." class="nv-input px-2.5 py-1.5 text-xs">
                    <button type="submit" class="sm:col-span-2 rounded-lg bg-nova-green px-3 py-1.5 text-xs font-semibold text-nova-accent">
                        Simpan Perubahan Goal
                    </button>
                </form>
            </div>
        @empty
            <div class="col-span-full py-10 text-center text-nova-text3">
                Belum ada goals. Buat goal keuangan (nabung/invest) atau goal ilmu di atas!
            </div>
        @endforelse
    </div>
</div>
