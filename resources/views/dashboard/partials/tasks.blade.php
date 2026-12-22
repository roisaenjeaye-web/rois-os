<div class="space-y-6">
    <div>
        <h2 class="text-base font-semibold text-white">Tambah Tugas Baru</h2>
        <form method="POST" action="{{ route('dashboard.tasks.store') }}" class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-12">
            @csrf
            <input type="text" name="title" required placeholder="Judul tugas..."
                   class="md:col-span-4 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-indigo-500 focus:outline-none">

            <select name="source"
                    class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white focus:border-indigo-500 focus:outline-none">
                <option value="kuliah">Kuliah</option>
                <option value="pribadi">Pribadi</option>
            </select>

            <input type="datetime-local" name="deadline" required
                   value="{{ now('Asia/Jakarta')->addDay()->format('Y-m-d\T23:59') }}"
                   class="md:col-span-3 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white focus:border-indigo-500 focus:outline-none">

            <input type="url" name="link" placeholder="Link opsional (https://...)"
                   class="md:col-span-2 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-indigo-500 focus:outline-none">

            <button type="submit"
                    class="md:col-span-1 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-500">
                Tambah
            </button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-800 text-xs uppercase text-slate-400">
                <tr>
                    <th class="py-3 pr-4">ID</th>
                    <th class="py-3 pr-4">Tugas</th>
                    <th class="py-3 pr-4">Sumber</th>
                    <th class="py-3 pr-4">Deadline (WIB)</th>
                    <th class="py-3 pr-4">Status</th>
                    <th class="py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/70">
                @forelse ($tasks as $task)
                    <tr class="hover:bg-slate-800/30">
                        <td class="py-3 pr-4 font-mono text-xs text-slate-400">#{{ $task->id }}</td>
                        <td class="py-3 pr-4">
                            <span class="font-medium {{ $task->status === 'done' ? 'line-through text-slate-500' : 'text-white' }}">
                                {{ $task->title }}
                            </span>
                            @if ($task->link)
                                <a href="{{ $task->link }}" target="_blank" rel="noopener" class="ml-1.5 text-xs text-indigo-400 hover:underline">↗ Link</a>
                            @endif
                        </td>
                        <td class="py-3 pr-4">
                            <span class="rounded-lg px-2 py-0.5 text-xs {{ $task->source === 'kuliah' ? 'bg-sky-500/15 text-sky-300' : 'bg-purple-500/15 text-purple-300' }}">
                                {{ $task->source }}
                            </span>
                        </td>
                        <td class="py-3 pr-4 font-mono text-xs {{ $task->status === 'pending' && $task->deadline->isPast() ? 'text-rose-400' : 'text-slate-300' }}">
                            {{ $task->deadline->timezone('Asia/Jakarta')->format('Y-m-d H:i') }}
                        </td>
                        <td class="py-3 pr-4">
                            <span class="rounded-lg px-2 py-0.5 text-xs {{ $task->status === 'done' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-amber-500/15 text-amber-300' }}">
                                {{ $task->status }}
                            </span>
                        </td>
                        <td class="py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <form method="POST" action="{{ route('dashboard.tasks.toggle', $task) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-slate-700 px-2.5 py-1 text-xs text-slate-200 hover:bg-slate-800">
                                        {{ $task->status === 'done' ? '↩️ Pending' : '✅ Selesai' }}
                                    </button>
                                </form>
                                <button type="button" onclick="toggleRow('edit-task-{{ $task->id }}')"
                                        class="rounded-lg border border-slate-700 px-2.5 py-1 text-xs text-slate-200 hover:bg-slate-800">
                                    ✏️ Edit
                                </button>
                                <form method="POST" action="{{ route('dashboard.tasks.destroy', $task) }}" onsubmit="return confirm('Hapus tugas ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-500/30 px-2.5 py-1 text-xs text-rose-300 hover:bg-rose-500/20">
                                        🗑️
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <tr id="edit-task-{{ $task->id }}" class="hidden bg-slate-950/70">
                        <td colspan="6" class="p-3">
                            <form method="POST" action="{{ route('dashboard.tasks.update', $task) }}" class="grid grid-cols-1 gap-2 md:grid-cols-12">
                                @csrf
                                @method('PUT')
                                <input type="text" name="title" value="{{ $task->title }}" required
                                       class="md:col-span-4 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <select name="source" class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                    <option value="kuliah" @selected($task->source === 'kuliah')>kuliah</option>
                                    <option value="pribadi" @selected($task->source === 'pribadi')>pribadi</option>
                                </select>
                                <input type="datetime-local" name="deadline" value="{{ $task->deadline->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') }}" required
                                       class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <select name="status" class="md:col-span-1 rounded-lg border border-slate-700 bg-slate-900 px-2 py-1.5 text-xs text-white">
                                    <option value="pending" @selected($task->status === 'pending')>pending</option>
                                    <option value="done" @selected($task->status === 'done')>done</option>
                                </select>
                                <input type="url" name="link" value="{{ $task->link }}" placeholder="Link..."
                                       class="md:col-span-2 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                                <button type="submit" class="md:col-span-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-500">
                                    Simpan
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500">Belum ada tugas tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
