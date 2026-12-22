<div class="space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div class="flex-1">
            <h2 class="text-base font-semibold text-white">Tambah Catatan Cepat</h2>
            <form method="POST" action="{{ route('dashboard.notes.store') }}" class="mt-3 space-y-3">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <input type="text" name="title" placeholder="Judul opsional..."
                           class="rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500">
                    <input type="text" name="tags" placeholder="Tags dipisah koma (ide,kuliah)"
                           class="rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500">
                </div>
                <textarea name="content" rows="3" required placeholder="Tulis catatan, ide, referensi, atau rangkuman..."
                          class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500"></textarea>
                <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
                    Simpan Catatan
                </button>
            </form>
        </div>

        <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2 lg:w-80">
            <input type="hidden" name="tab" value="notes">
            <input type="text" name="q" value="{{ $noteSearch }}" placeholder="Cari catatan atau tag..."
                   class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500">
            <button type="submit" class="rounded-xl border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-slate-200 hover:bg-slate-700">
                Cari
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        @forelse ($notes as $note)
            <div class="rounded-xl border border-slate-800 bg-slate-950/60 p-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="font-semibold text-white">{{ $note->title ?: "Catatan #{$note->id}" }}</h3>
                        <p class="text-xs text-slate-500">{{ $note->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="toggleRow('edit-note-{{ $note->id }}')"
                                class="rounded-lg border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:bg-slate-800">
                            ✏️
                        </button>
                        <form method="POST" action="{{ route('dashboard.notes.destroy', $note) }}" onsubmit="return confirm('Hapus catatan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-500/30 px-2 py-1 text-xs text-rose-300 hover:bg-rose-500/20">
                                🗑️
                            </button>
                        </form>
                    </div>
                </div>

                <p class="mt-3 whitespace-pre-line text-sm text-slate-300">{{ $note->content }}</p>

                @if ($note->tagList() !== [])
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($note->tagList() as $tag)
                            <span class="rounded-full bg-indigo-500/15 px-2.5 py-0.5 text-xs text-indigo-300">#{{ $tag }}</span>
                        @endforeach
                    </div>
                @endif

                <form id="edit-note-{{ $note->id }}" method="POST" action="{{ route('dashboard.notes.update', $note) }}" class="mt-3 hidden space-y-2 border-t border-slate-800 pt-3">
                    @csrf
                    @method('PUT')
                    <input type="text" name="title" value="{{ $note->title }}" placeholder="Judul"
                           class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                    <textarea name="content" rows="3" required
                              class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">{{ $note->content }}</textarea>
                    <input type="text" name="tags" value="{{ $note->tags }}" placeholder="Tags"
                           class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white">
                    <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-500">
                        Simpan Perubahan
                    </button>
                </form>
            </div>
        @empty
            <div class="col-span-full py-8 text-center text-slate-500">
                Belum ada catatan{{ $noteSearch !== '' ? " untuk \"{$noteSearch}\"" : '' }}.
            </div>
        @endforelse
    </div>
</div>
