<div class="space-y-6">
    @php
        $woMin = (int) $lifestyleSummary['week']['workout_minutes'];
        $gmMin = (int) $lifestyleSummary['week']['gaming_minutes'];
        $totalMin = max(1, $woMin + $gmMin);
        $woPct = round(($woMin / $totalMin) * 100);
    @endphp

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="nv-subcard p-4">
            <div class="flex items-center justify-between text-xs text-nova-text2">
                <span>Workout Minggu Ini</span>
                <span>Hari ini: {{ $lifestyleSummary['today']['workout_minutes'] }} mnt</span>
            </div>
            <p class="font-display mt-2 text-2xl font-extrabold text-nova-green">
                {{ $lifestyleSummary['week']['workout_sessions'] }} Sesi &bull; {{ $woMin }} Menit
            </p>
        </div>

        <div class="nv-subcard p-4">
            <div class="flex items-center justify-between text-xs text-nova-text2">
                <span>Gaming Timebox Minggu Ini</span>
                <span>Hari ini: {{ $lifestyleSummary['today']['gaming_minutes'] }} mnt</span>
            </div>
            <p class="font-display mt-2 text-2xl font-extrabold text-nova-sky">
                {{ $lifestyleSummary['week']['gaming_sessions'] }} Sesi &bull; {{ $gmMin }} Menit
            </p>
        </div>
    </div>

    @if ($woMin + $gmMin > 0)
        <div class="nv-subcard p-3.5">
            <div class="flex items-center justify-between text-[11px] text-nova-text2">
                <span>Rasio Keseimbangan Minggu Ini</span>
                <span><strong class="text-nova-green">{{ $woPct }}% Workout</strong> / <strong class="text-nova-sky">{{ 100 - $woPct }}% Gaming</strong></span>
            </div>
            <div class="mt-2 flex h-2 w-full overflow-hidden rounded-full bg-nova-bg2">
                <div class="bg-nova-green transition-all duration-700" style="width: {{ $woPct }}%"></div>
                <div class="bg-nova-sky transition-all duration-700" style="width: {{ 100 - $woPct }}%"></div>
            </div>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display text-base font-bold text-nova-text">Riwayat Workout &amp; Gaming</h2>
            <p class="text-xs text-nova-text2">Rekap keseimbangan fisik &amp; hiburan minggu ini</p>
        </div>
        <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'lifestyle']) }}" class="nv-btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>Catat Sesi</span>
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-nova-border text-[11px] uppercase tracking-wider text-nova-text3">
                <tr>
                    <th class="py-3 pr-4">Waktu (WIB)</th>
                    <th class="py-3 pr-4">Kategori</th>
                    <th class="py-3 pr-4">Aktivitas</th>
                    <th class="py-3 pr-4">Durasi</th>
                    <th class="py-3 pr-4">Catatan</th>
                    <th class="py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-nova-border/70">
                @forelse ($lifestyleLogs as $log)
                    <tr class="transition duration-300 hover:bg-nova-bg3/60">
                        <td class="py-3 pr-4 font-mono text-xs text-nova-text2">{{ $log->logged_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                        <td class="py-3 pr-4">
                            <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $log->category === 'workout' ? 'border-nova-green/30 bg-nova-green/10 text-nova-green' : 'border-nova-sky/30 bg-nova-sky/10 text-nova-sky2' }}">
                                {{ $log->category === 'workout' ? 'Workout' : 'Gaming' }}
                            </span>
                        </td>
                        <td class="py-3 pr-4 font-medium text-nova-text">{{ $log->activity }}</td>
                        <td class="py-3 pr-4 font-mono text-xs text-nova-text">{{ $log->duration_minutes }} menit</td>
                        <td class="py-3 pr-4 text-nova-text2">{{ $log->notes ?: '-' }}</td>
                        <td class="py-3 text-right">
                            <form method="POST" action="{{ route('dashboard.lifestyle.destroy', $log) }}" data-confirm="Hapus catatan {{ $log->activity }}?">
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
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-10 text-center text-xs text-nova-text3">Belum ada sesi workout atau gaming tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
