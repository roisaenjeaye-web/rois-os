<div class="space-y-6">
    <div>
        <h2 class="text-base font-semibold text-white">Tambah Jadwal Perawatan Cupang</h2>
        <form method="POST" action="{{ route('dashboard.betta.store') }}" class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-12">
            @csrf
            <input type="text" name="tank_name" required placeholder="Nama Tank (mis: Tank Alpha)"
                   class="md:col-span-3 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500">

            <select name="activity" class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                @foreach (\App\Models\BettaSchedule::ACTIVITIES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>

            <select name="schedule_type" class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                <option value="interval">Interval (Hari)</option>
                <option value="weekly">Mingguan (Hari)</option>
            </select>

            <input type="text" name="schedule_value" required placeholder="3 atau sunday"
                   class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500">

            <input type="text" name="notes" placeholder="Catatan opsional"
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
                    <th class="py-3 pr-4">Tank</th>
                    <th class="py-3 pr-4">Aktivitas</th>
                    <th class="py-3 pr-4">Jadwal</th>
                    <th class="py-3 pr-4">Terakhir Selesai</th>
                    <th class="py-3 pr-4">Status Hari Ini</th>
                    <th class="py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/70">
                @forelse ($bettaSchedules as $betta)
                    @php
                        $isDue = $betta->isDueOn($now);
                        $isDoneToday = $betta->isDoneToday($now);
                    @endphp
                    <tr class="hover:bg-slate-800/30">
                        <td class="py-3 pr-4 font-medium text-white">
                            {{ $betta->tank_name }}
                            @if ($betta->notes)
                                <div class="text-xs font-normal text-slate-400">{{ $betta->notes }}</div>
                            @endif
                        </td>
                        <td class="py-3 pr-4 text-slate-200">{{ $betta->activityLabel() }}</td>
                        <td class="py-3 pr-4 text-xs text-slate-300">
                            {{ $betta->schedule_type === 'interval' ? "Setiap {$betta->schedule_value} hari" : 'Tiap '.ucfirst($betta->schedule_value) }}
                        </td>
                        <td class="py-3 pr-4 font-mono text-xs text-slate-400">
                            {{ $betta->last_done_at ? $betta->last_done_at->timezone('Asia/Jakarta')->format('Y-m-d H:i') : 'Belum pernah' }}
                        </td>
                        <td class="py-3 pr-4">
                            @if (! $betta->is_active)
                                <span class="rounded-lg bg-slate-800 px-2 py-0.5 text-xs text-slate-400">Nonaktif</span>
                            @elseif ($isDoneToday)
                                <span class="rounded-lg bg-emerald-500/15 px-2 py-0.5 text-xs text-emerald-300">Sudah hari ini</span>
                            @elseif ($isDue)
                                <span class="rounded-lg bg-amber-500/15 px-2 py-0.5 text-xs text-amber-300">Jatuh tempo</span>
                            @else
                                <span class="rounded-lg bg-slate-800 px-2 py-0.5 text-xs text-slate-300">Terjadwal</span>
                            @endif
                        </td>
                        <td class="py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <form method="POST" action="{{ route('dashboard.betta.done', $betta) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-2.5 py-1 text-xs text-emerald-300 hover:bg-emerald-500/20">
                                        ✅ Sudah
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('dashboard.betta.toggle', $betta) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-slate-700 px-2.5 py-1 text-xs text-slate-200 hover:bg-slate-800">
                                        {{ $betta->is_active ? 'Pause' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <button type="button" onclick="toggleRow('edit-betta-{{ $betta->id }}')"
                                        class="rounded-lg border border-slate-700 px-2.5 py-1 text-xs text-slate-200 hover:bg-slate-800">
                                    ✏️ Edit
                                </button>
                                <form method="POST" action="{{ route('dashboard.betta.destroy', $betta) }}" onsubmit="return confirm('Hapus jadwal cupang ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-500/30 px-2.5 py-1 text-xs text-rose-300 hover:bg-rose-500/20">
                                        🗑️
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <tr id="edit-betta-{{ $betta->id }}" class="hidden bg-slate-950/70">
                        <td colspan="6" class="p-3">
                            <form method="POST" action="{{ route('dashboard.betta.update', $betta) }}" class="grid grid-cols-1 gap-2 md:grid-cols-12">
                                @csrf
                                @method('PUT')
                                <input type="text" name="tank_name" value="{{ $betta->tank_name }}" required
                                       class="md:col-span-3 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <select name="activity" class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                    @foreach (\App\Models\BettaSchedule::ACTIVITIES as $key => $label)
                                        <option value="{{ $key }}" @selected($betta->activity === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <select name="schedule_type" class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                    <option value="interval" @selected($betta->schedule_type === 'interval')>interval</option>
                                    <option value="weekly" @selected($betta->schedule_type === 'weekly')>weekly</option>
                                </select>
                                <input type="text" name="schedule_value" value="{{ $betta->schedule_value }}" required
                                       class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <input type="text" name="notes" value="{{ $betta->notes }}" placeholder="Catatan..."
                                       class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <input type="hidden" name="is_active" value="{{ $betta->is_active ? '1' : '0' }}">
                                <button type="submit" class="md:col-span-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-500">
                                    Simpan
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500">Belum ada jadwal perawatan cupang.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
