<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display text-base font-bold text-nova-text">Tugas, Janji &amp; Jadwal Urgent ({{ $tasks->where('status', 'pending')->count() }} Pending)</h2>
            <p class="text-xs text-nova-text2">Pengingat berjenjang H-30 s/d D-30 otomatis aktif (jadwal kuliah dikecualikan)</p>
        </div>
        <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'tasks']) }}" class="nv-btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>Tambah Tugas / Janji</span>
        </a>
    </div>

    {{-- Interactive Category & Status Filter Pills --}}
    <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-1">
        @foreach (['all' => 'Semua', 'pending' => 'Pending', 'janji' => 'Janji', 'urgent' => 'Urgent', 'kuliah' => 'Kuliah', 'pribadi' => 'Pribadi', 'done' => 'Selesai'] as $fKey => $fLabel)
            <button
                type="button"
                data-task-filter="{{ $fKey }}"
                onclick="filterTaskRows('{{ $fKey }}')"
                class="task-filter-btn shrink-0 rounded-xl border px-3 py-1.5 text-xs font-medium transition {{ $fKey === 'all' ? 'border-nova-sky bg-nova-sky4 text-nova-sky2' : 'border-nova-border bg-nova-bg3 text-nova-text2 hover:border-nova-border2 hover:text-nova-text' }}"
            >
                {{ $fLabel }}
            </button>
        @endforeach
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-nova-border text-[11px] uppercase tracking-wider text-nova-text3">
                <tr>
                    <th class="py-3 pr-4">Tugas / Janji</th>
                    <th class="py-3 pr-4">Kategori</th>
                    <th class="py-3 pr-4">Deadline (WIB)</th>
                    <th class="py-3 pr-4">Pengingat</th>
                    <th class="py-3 pr-4">Status</th>
                    <th class="py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-nova-border/70">
                @forelse ($tasks as $task)
                    <tr
                        data-task-row="1"
                        data-task-status="{{ $task->status }}"
                        data-task-source="{{ $task->source }}"
                        data-edit-row="edit-task-{{ $task->id }}"
                        class="transition duration-300 hover:bg-nova-bg3/60"
                    >
                        <td class="py-3.5 pr-4">
                            <div class="flex items-start gap-2.5">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $task->status === 'done' ? 'bg-nova-green' : ($task->deadline->isPast() ? 'bg-nova-red' : 'bg-nova-amber') }}"></span>
                                <div>
                                    <span class="font-medium {{ $task->status === 'done' ? 'line-through text-nova-text3' : 'text-nova-text' }}">
                                        {{ $task->title }}
                                    </span>
                                    <span class="ml-1.5 font-mono text-[11px] text-nova-text3">#{{ $task->id }}</span>
                                    @if ($task->link)
                                        <a href="{{ $task->link }}" target="_blank" rel="noopener" class="ml-1.5 text-xs text-nova-sky hover:text-nova-sky2">&nearr; Link</a>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 pr-4">
                            @php
                                $srcBadge = match ($task->source) {
                                    'urgent' => 'border-nova-red/35 bg-nova-red/10 text-nova-red',
                                    'janji' => 'border-nova-amber/35 bg-nova-amber/10 text-nova-amber',
                                    'kuliah' => 'border-nova-sky/30 bg-nova-sky/10 text-nova-sky2',
                                    default => 'border-nova-border2 bg-nova-bg3 text-nova-text2',
                                };
                            @endphp
                            <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $srcBadge }}">
                                {{ $task->sourceLabel() }}
                            </span>
                        </td>
                        <td class="py-3.5 pr-4 font-mono text-xs {{ $task->status === 'pending' && $task->deadline->isPast() ? 'text-nova-red font-semibold' : 'text-nova-text2' }}">
                            {{ $task->deadline->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                        </td>
                        <td class="py-3.5 pr-4 text-xs">
                            @php $cd = $taskCountdowns[$task->id] ?? ['last_stage' => null, 'next_stage' => null]; @endphp
                            @if ($task->status === 'done')
                                <span class="text-nova-text3">Selesai</span>
                            @elseif (! empty($cd['next_stage']) || ! empty($cd['last_stage']))
                                <div class="flex flex-wrap items-center gap-1">
                                    @if (! empty($cd['last_stage']))
                                        <span class="rounded-md border border-nova-border2 bg-nova-bg3 px-1.5 py-0.5 font-mono text-[10px] text-nova-text2">
                                            {{ $cd['last_stage'] }}
                                        </span>
                                    @endif
                                    @if (! empty($cd['next_stage']))
                                        <span class="rounded-md border border-nova-sky/30 bg-nova-sky/10 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-nova-sky2">
                                            &rarr; {{ $cd['next_stage'] }}
                                        </span>
                                    @endif
                                </div>
                            @else
                                <span class="text-nova-text3">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 pr-4">
                            <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $task->status === 'done' ? 'border-nova-green/30 bg-nova-green/10 text-nova-green' : 'border-nova-amber/30 bg-nova-amber/10 text-nova-amber' }}">
                                {{ $task->status === 'done' ? 'Selesai' : 'Pending' }}
                            </span>
                        </td>
                        <td class="py-3.5 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <form method="POST" action="{{ route('dashboard.tasks.toggle', $task) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" title="{{ $task->status === 'done' ? 'Kembalikan ke Pending' : 'Tandai Selesai' }}"
                                            class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 text-xs font-medium transition {{ $task->status === 'done' ? 'border-nova-border2 bg-nova-bg3 text-nova-text2 hover:text-nova-text' : 'border-nova-green/35 bg-nova-green/10 text-nova-green hover:bg-nova-green/20' }}">
                                        @if ($task->status === 'done')
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="1 4 1 10 7 10" />
                                                <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10" />
                                            </svg>
                                            <span>Batal</span>
                                        @else
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12" />
                                            </svg>
                                            <span>Selesai</span>
                                        @endif
                                    </button>
                                </form>

                                <button type="button" onclick="toggleRow('edit-task-{{ $task->id }}')" title="Edit Tugas"
                                        class="nv-btn-ghost inline-flex h-8 w-8 items-center justify-center">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                                    </svg>
                                </button>

                                <form method="POST" action="{{ route('dashboard.tasks.destroy', $task) }}" data-confirm="Hapus tugas &quot;{{ $task->title }}&quot;?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Hapus Tugas"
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
                    <tr id="edit-task-{{ $task->id }}" class="hidden bg-nova-bg3/50">
                        <td colspan="6" class="p-3.5">
                            <form method="POST" action="{{ route('dashboard.tasks.update', $task) }}" class="grid grid-cols-1 gap-2 md:grid-cols-12">
                                @csrf
                                @method('PUT')
                                <input type="text" name="title" value="{{ $task->title }}" required class="nv-input md:col-span-4 px-2.5 py-2 text-xs">
                                <select name="source" class="nv-input md:col-span-2 px-2.5 py-2 text-xs">
                                    @foreach (\App\Models\Task::SOURCES as $srcKey => $srcLabel)
                                        <option value="{{ $srcKey }}" @selected($task->source === $srcKey)>{{ $srcLabel }}</option>
                                    @endforeach
                                </select>
                                <input type="datetime-local" step="1" name="deadline" value="{{ $task->deadline->timezone('Asia/Jakarta')->format('Y-m-d\TH:i:s') }}" required class="nv-input md:col-span-2 px-2.5 py-2 text-xs">
                                <select name="status" class="nv-input md:col-span-1 px-2 py-2 text-xs">
                                    <option value="pending" @selected($task->status === 'pending')>pending</option>
                                    <option value="done" @selected($task->status === 'done')>done</option>
                                </select>
                                <input type="url" name="link" value="{{ $task->link }}" placeholder="Link..." class="nv-input md:col-span-2 px-2.5 py-2 text-xs">
                                <button type="submit" class="rounded-lg bg-nova-green px-3 py-2 text-xs font-semibold text-nova-accent hover:opacity-90 md:col-span-1">
                                    Simpan
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center">
                            <div class="mx-auto flex max-w-xs flex-col items-center gap-2 text-nova-text3">
                                <svg class="h-8 w-8 opacity-60" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 11l3 3L22 4" />
                                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                                </svg>
                                <p class="text-xs">Belum ada tugas atau janji tercatat.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
    function filterTaskRows(filterKey) {
        document.querySelectorAll('.task-filter-btn').forEach((btn) => {
            const active = btn.dataset.taskFilter === filterKey;
            btn.className = `task-filter-btn shrink-0 rounded-xl border px-3 py-1.5 text-xs font-medium transition ${
                active
                    ? 'border-nova-sky bg-nova-sky4 text-nova-sky2'
                    : 'border-nova-border bg-nova-bg3 text-nova-text2 hover:border-nova-border2 hover:text-nova-text'
            }`;
        });

        document.querySelectorAll('tr[data-task-row]').forEach((row) => {
            const status = row.dataset.taskStatus;
            const source = row.dataset.taskSource;
            const show = filterKey === 'all'
                || (filterKey === 'pending' && status === 'pending')
                || (filterKey === 'done' && status === 'done')
                || source === filterKey;
            row.classList.toggle('hidden', !show);
            const editEl = document.getElementById(row.dataset.editRow || '');
            if (!show && editEl) {
                editEl.classList.add('hidden');
            }
        });
    }
</script>
