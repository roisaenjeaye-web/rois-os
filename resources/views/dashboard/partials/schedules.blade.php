<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display text-base font-bold text-nova-text">Jadwal Kuliah Mingguan ({{ $schedules->where('is_active', true)->count() }} Aktif)</h2>
            <p class="text-xs text-nova-text2">Tersinkron otomatis ke Kalender &amp; pengingat pagi (dikecualikan dari ping D-30)</p>
        </div>
        <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'schedules']) }}" class="nv-btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>Tambah Jadwal</span>
        </a>
    </div>

    @php
        $schedulesByDay = $schedules->groupBy('day_of_week');
        $todayCanonical = mb_strtolower($now->englishDayOfWeek);
    @endphp

    @if ($schedules->isEmpty())
        <div class="rounded-2xl border border-dashed border-nova-border py-12 text-center">
            <div class="mx-auto flex max-w-xs flex-col items-center gap-2 text-nova-text3">
                <svg class="h-8 w-8 opacity-60" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
                </svg>
                <p class="text-xs">Belum ada jadwal kuliah rutin.</p>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach (\App\Models\ClassSchedule::DAY_LABELS as $dayKey => $dayLabel)
                @php
                    $dayItems = $schedulesByDay->get($dayKey, collect());
                @endphp
                @if ($dayItems->isNotEmpty())
                    <div class="nv-subcard p-4 {{ $dayKey === $todayCanonical ? 'ring-1 ring-nova-sky/40' : '' }}">
                        <div class="flex items-center justify-between border-b border-nova-border pb-2.5">
                            <div class="flex items-center gap-2">
                                <span class="font-display text-sm font-bold text-nova-text">{{ $dayLabel }}</span>
                                @if ($dayKey === $todayCanonical)
                                    <span class="rounded-full border border-nova-sky/30 bg-nova-sky/10 px-2 py-0.5 text-[10px] font-semibold text-nova-sky2">
                                        Hari Ini
                                    </span>
                                @endif
                            </div>
                            <span class="text-[11px] text-nova-text3">{{ $dayItems->count() }} matkul</span>
                        </div>

                        <div class="mt-3 space-y-2.5">
                            @foreach ($dayItems as $schedule)
                                <div class="rounded-xl border border-nova-border bg-nova-bg2 p-3 transition hover:border-nova-border2">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono text-xs font-semibold text-nova-sky2">
                                                    {{ substr((string) $schedule->start_time, 0, 5) }} - {{ substr((string) $schedule->end_time, 0, 5) }} WIB
                                                </span>
                                                <span class="rounded-full border px-2 py-0.5 text-[10px] font-medium {{ $schedule->is_active ? 'border-nova-green/30 bg-nova-green/10 text-nova-green' : 'border-nova-border bg-nova-bg3 text-nova-text3' }}">
                                                    {{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </div>
                                            <p class="font-display mt-1 font-bold text-nova-text {{ $schedule->is_active ? '' : 'opacity-60' }}">
                                                {{ $schedule->course_name }}
                                            </p>
                                            <p class="text-xs text-nova-text2">{{ $schedule->room_or_link ?: 'Tanpa ruangan / link' }}</p>
                                        </div>

                                        <div class="flex shrink-0 items-center gap-1">
                                            <form method="POST" action="{{ route('dashboard.schedules.toggle', $schedule) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="nv-btn-ghost px-2 py-1 text-[11px]">
                                                    {{ $schedule->is_active ? 'Pause' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <button type="button" onclick="toggleRow('edit-schedule-{{ $schedule->id }}')" title="Edit"
                                                    class="nv-btn-ghost inline-flex h-7 w-7 items-center justify-center">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                                                </svg>
                                            </button>
                                            <form method="POST" action="{{ route('dashboard.schedules.destroy', $schedule) }}" data-confirm="Hapus jadwal {{ $schedule->course_name }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus"
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-nova-red/30 bg-nova-red/10 text-nova-red transition hover:bg-nova-red/20">
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                                        <polyline points="3 6 5 6 21 6" />
                                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                    <form id="edit-schedule-{{ $schedule->id }}" method="POST" action="{{ route('dashboard.schedules.update', $schedule) }}" class="mt-3 hidden grid grid-cols-1 gap-2 border-t border-nova-border pt-3 sm:grid-cols-6">
                                        @csrf
                                        @method('PUT')
                                        <select name="day_of_week" class="nv-input sm:col-span-2 px-2 py-1.5 text-xs">
                                            @foreach (\App\Models\ClassSchedule::DAY_LABELS as $key => $label)
                                                <option value="{{ $key }}" @selected($schedule->day_of_week === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="course_name" value="{{ $schedule->course_name }}" required class="nv-input sm:col-span-4 px-2 py-1.5 text-xs">
                                        <input type="time" name="start_time" value="{{ substr((string) $schedule->start_time, 0, 5) }}" required class="nv-input sm:col-span-2 px-2 py-1.5 text-xs">
                                        <input type="time" name="end_time" value="{{ substr((string) $schedule->end_time, 0, 5) }}" required class="nv-input sm:col-span-2 px-2 py-1.5 text-xs">
                                        <input type="text" name="room_or_link" value="{{ $schedule->room_or_link }}" class="nv-input sm:col-span-2 px-2 py-1.5 text-xs">
                                        <input type="hidden" name="is_active" value="{{ $schedule->is_active ? '1' : '0' }}">
                                        <button type="submit" class="rounded-lg bg-nova-green px-3 py-1.5 text-xs font-semibold text-nova-accent sm:col-span-6">
                                            Simpan Perubahan
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</div>
