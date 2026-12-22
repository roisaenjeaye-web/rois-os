<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display text-base font-bold text-nova-text">Rekap Presensi Kuliah (Target 15 Pertemuan)</h2>
            <p class="text-xs text-nova-text2">Pantau persentase kehadiran per mata kuliah lewat matriks 15 pertemuan</p>
        </div>
        <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'attendance']) }}" class="nv-btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>Catat Presensi Manual</span>
        </a>
    </div>

    <div>
        <h3 class="mb-3 text-xs font-semibold uppercase tracking-wider text-nova-text2">Matriks Kehadiran 15 Pertemuan</h3>
        <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($attendanceSummaries as $course)
                @php
                    $barWidth = min(100, round(($course['total_recorded'] / max(1, $course['target_meetings'])) * 100, 1));
                    $barColor = $course['is_warning'] ? 'var(--red)' : 'var(--green)';
                    $targetSlots = max(15, (int) $course['target_meetings']);
                @endphp
                <div class="nv-subcard flex flex-col justify-between p-4">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h4 class="font-display font-bold text-nova-text">{{ $course['course_name'] }}</h4>
                                <p class="mt-0.5 text-xs text-nova-text2">
                                    Hadir {{ $course['hadir'] }} &bull; Izin {{ $course['izin'] }} &bull; Sakit {{ $course['sakit'] }} &bull; Alpa {{ $course['alpa'] }}
                                </p>
                            </div>
                            <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $course['is_warning'] ? 'border-nova-red/40 bg-nova-red/15 text-nova-red' : 'border-nova-green/30 bg-nova-green/10 text-nova-green' }}">
                                {{ $course['attendance_pct'] }}%
                            </span>
                        </div>

                        {{-- 15-Slot Visual Tracker Matrix --}}
                        <div class="mt-3.5 flex flex-wrap items-center gap-1" title="{{ $course['total_recorded'] }} dari {{ $targetSlots }} pertemuan">
                            @for ($slot = 1; $slot <= $targetSlots; $slot++)
                                @php
                                    if ($slot <= $course['hadir']) {
                                        $slotCls = 'bg-nova-green border-nova-green';
                                    } elseif ($slot <= $course['hadir'] + $course['izin'] + $course['sakit']) {
                                        $slotCls = 'bg-nova-amber border-nova-amber';
                                    } elseif ($slot <= $course['total_recorded']) {
                                        $slotCls = 'bg-nova-red border-nova-red';
                                    } else {
                                        $slotCls = 'bg-nova-bg2 border-nova-border2';
                                    }
                                @endphp
                                <span class="h-2.5 w-2.5 rounded-[3px] border {{ $slotCls }}"></span>
                            @endfor
                        </div>

                        <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-nova-bg2">
                            <div class="nv-bar-fill h-full rounded-full" style="width: 0%; background: {{ $barColor }}" data-bar-width="{{ $barWidth }}%"></div>
                        </div>
                    </div>

                    <div class="mt-3.5 flex items-center justify-between border-t border-nova-border pt-3 text-xs text-nova-text2">
                        <span>Pertemuan: <strong class="font-display text-nova-text">{{ $course['total_recorded'] }}/{{ $course['target_meetings'] }}</strong> (sisa {{ $course['remaining_meetings'] }})</span>
                        <form method="POST" action="{{ route('dashboard.attendance.store') }}">
                            @csrf
                            <input type="hidden" name="class_schedule_id" value="{{ $course['schedule_id'] }}">
                            <input type="hidden" name="course_name" value="{{ $course['course_name'] }}">
                            <input type="hidden" name="status" value="hadir">
                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-nova-green/40 bg-nova-green/10 px-2.5 py-1.5 text-xs font-semibold text-nova-green transition hover:bg-nova-green/20">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                                <span>{{ $course['attended_today'] ? 'Hadir Lagi' : 'Hadir' }}</span>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-nova-border py-10 text-center text-xs text-nova-text3">
                    Belum ada data mata kuliah. Tambahkan di Jadwal Kuliah atau Input Center.
                </div>
            @endforelse
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-nova-border text-[11px] uppercase tracking-wider text-nova-text3">
                <tr>
                    <th class="py-3 pr-4">Waktu (WIB)</th>
                    <th class="py-3 pr-4">Mata Kuliah</th>
                    <th class="py-3 pr-4">Pertemuan</th>
                    <th class="py-3 pr-4">Status</th>
                    <th class="py-3 pr-4">Catatan</th>
                    <th class="py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-nova-border/70">
                @forelse ($attendances as $item)
                    <tr class="transition duration-300 hover:bg-nova-bg3/60">
                        <td class="py-3 pr-4 font-mono text-xs text-nova-text2">{{ $item->attended_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                        <td class="py-3 pr-4 font-medium text-nova-text">{{ $item->course_name }}</td>
                        <td class="py-3 pr-4 font-mono text-xs text-nova-sky2">#{{ $item->meeting_number }}</td>
                        <td class="py-3 pr-4">
                            <span class="rounded-full border px-2.5 py-0.5 text-[11px] uppercase {{ $item->status === 'hadir' ? 'border-nova-green/30 bg-nova-green/10 text-nova-green' : ($item->status === 'alpa' ? 'border-nova-red/30 bg-nova-red/10 text-nova-red' : 'border-nova-amber/30 bg-nova-amber/10 text-nova-amber') }}">
                                {{ $item->status }}
                            </span>
                        </td>
                        <td class="py-3 pr-4 text-nova-text2">{{ $item->notes ?: '-' }}</td>
                        <td class="py-3 text-right">
                            <form method="POST" action="{{ route('dashboard.attendance.destroy', $item) }}" data-confirm="Hapus catatan absen {{ $item->course_name }} #{{ $item->meeting_number }}?">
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
                        <td colspan="6" class="py-10 text-center text-xs text-nova-text3">Belum ada riwayat presensi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
