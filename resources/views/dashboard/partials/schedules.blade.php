<div class="space-y-6">
    <div>
        <h2 class="text-base font-semibold text-white">Tambah Jadwal Kuliah</h2>
        <form method="POST" action="{{ route('dashboard.schedules.store') }}" class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-12">
            @csrf
            <select name="day_of_week" class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                @foreach (\App\Models\ClassSchedule::DAY_LABELS as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>

            <input type="text" name="course_name" required placeholder="Nama mata kuliah..."
                   class="md:col-span-3 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500">

            <input type="time" name="start_time" required value="08:00"
                   class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">

            <input type="time" name="end_time" required value="10:00"
                   class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">

            <input type="text" name="room_or_link" placeholder="Ruang / Link Zoom"
                   class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500">

            <button type="submit" class="md:col-span-1 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
                Tambah
            </button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-800 text-xs uppercase text-slate-400">
                <tr>
                    <th class="py-3 pr-4">Hari</th>
                    <th class="py-3 pr-4">Jam (WIB)</th>
                    <th class="py-3 pr-4">Mata Kuliah</th>
                    <th class="py-3 pr-4">Ruang / Link</th>
                    <th class="py-3 pr-4">Status</th>
                    <th class="py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/70">
                @forelse ($schedules as $schedule)
                    <tr class="hover:bg-slate-800/30">
                        <td class="py-3 pr-4 font-medium text-white">{{ $schedule->dayLabel() }}</td>
                        <td class="py-3 pr-4 font-mono text-xs text-slate-300">
                            {{ substr((string) $schedule->start_time, 0, 5) }} - {{ substr((string) $schedule->end_time, 0, 5) }}
                        </td>
                        <td class="py-3 pr-4 text-white">{{ $schedule->course_name }}</td>
                        <td class="py-3 pr-4 text-slate-400">{{ $schedule->room_or_link ?: '-' }}</td>
                        <td class="py-3 pr-4">
                            <span class="rounded-lg px-2 py-0.5 text-xs {{ $schedule->is_active ? 'bg-emerald-500/15 text-emerald-300' : 'bg-slate-800 text-slate-400' }}">
                                {{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <form method="POST" action="{{ route('dashboard.schedules.toggle', $schedule) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-slate-700 px-2.5 py-1 text-xs text-slate-200 hover:bg-slate-800">
                                        {{ $schedule->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <button type="button" onclick="toggleRow('edit-schedule-{{ $schedule->id }}')"
                                        class="rounded-lg border border-slate-700 px-2.5 py-1 text-xs text-slate-200 hover:bg-slate-800">
                                    ✏️ Edit
                                </button>
                                <form method="POST" action="{{ route('dashboard.schedules.destroy', $schedule) }}" onsubmit="return confirm('Hapus jadwal ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-500/30 px-2.5 py-1 text-xs text-rose-300 hover:bg-rose-500/20">
                                        🗑️
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <tr id="edit-schedule-{{ $schedule->id }}" class="hidden bg-slate-950/70">
                        <td colspan="6" class="p-3">
                            <form method="POST" action="{{ route('dashboard.schedules.update', $schedule) }}" class="grid grid-cols-1 gap-2 md:grid-cols-12">
                                @csrf
                                @method('PUT')
                                <select name="day_of_week" class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                    @foreach (\App\Models\ClassSchedule::DAY_LABELS as $key => $label)
                                        <option value="{{ $key }}" @selected($schedule->day_of_week === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="course_name" value="{{ $schedule->course_name }}" required
                                       class="md:col-span-3 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <input type="time" name="start_time" value="{{ substr((string) $schedule->start_time, 0, 5) }}" required
                                       class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <input type="time" name="end_time" value="{{ substr((string) $schedule->end_time, 0, 5) }}" required
                                       class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <input type="text" name="room_or_link" value="{{ $schedule->room_or_link }}"
                                       class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <input type="hidden" name="is_active" value="{{ $schedule->is_active ? '1' : '0' }}">
                                <button type="submit" class="md:col-span-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-500">
                                    Simpan
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500">Belum ada jadwal kuliah.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
