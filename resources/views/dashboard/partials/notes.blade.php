@php
    $allTags = $notes
        ->flatMap(fn (\App\Models\Note $n): array => $n->tagList())
        ->map(fn (string $t): string => mb_strtolower($t))
        ->unique()
        ->sort()
        ->values();
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="font-display text-base font-bold text-nova-text">Arsip Catatan ({{ $notes->count() }})</h2>
            <p class="text-xs text-nova-text2">Second brain, rangkuman ide, &amp; referensi bertag</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="notes">
                <input type="text" name="q" value="{{ $noteSearch }}" placeholder="Cari catatan atau tag..." class="nv-input w-48 px-3.5 py-2 text-xs sm:w-64">
                <button type="submit" class="nv-btn-ghost px-3.5 py-2 text-xs font-medium">
                    Cari
                </button>
            </form>
            <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'notes']) }}" class="nv-btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19" />
                    <line x1="5" y1="12" x2="19" y2="12" />
                </svg>
                <span>Tulis Catatan</span>
            </a>
        </div>
    </div>

    @if ($allTags->isNotEmpty())
        <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-1">
            <button type="button" data-note-tag="__all__" onclick="filterNotesByTag('__all__')"
                    class="note-tag-btn shrink-0 rounded-full border border-nova-sky bg-nova-sky4 px-3 py-1 text-[11px] font-medium text-nova-sky2 transition">
                Semua Tag
            </button>
            @foreach ($allTags as $tagItem)
                <button type="button" data-note-tag="{{ $tagItem }}" onclick="filterNotesByTag('{{ $tagItem }}')"
                        class="note-tag-btn shrink-0 rounded-full border border-nova-border bg-nova-bg3 px-3 py-1 text-[11px] font-medium text-nova-text2 transition hover:border-nova-border2 hover:text-nova-text">
                    #{{ $tagItem }}
                </button>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        @forelse ($notes as $note)
            @php
                $lowerTags = array_map(fn (string $t): string => mb_strtolower($t), $note->tagList());
            @endphp
            <div data-note-card="1" data-note-tags="{{ implode(',', $lowerTags) }}" class="nv-subcard p-4 transition duration-300 hover:-translate-y-0.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="font-display font-bold text-nova-text">{{ $note->title ?: "Catatan #{$note->id}" }}</h3>
                        <p class="text-xs text-nova-text3">{{ $note->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="toggleRow('edit-note-{{ $note->id }}')" title="Edit Catatan"
                                class="nv-btn-ghost inline-flex h-8 w-8 items-center justify-center">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                            </svg>
                        </button>
                        <form method="POST" action="{{ route('dashboard.notes.destroy', $note) }}" data-confirm="Hapus catatan ini?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="Hapus Catatan"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-nova-red/30 bg-nova-red/10 text-nova-red transition hover:bg-nova-red/20">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="3 6 5 6 21 6" />
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>

                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-nova-text2">{{ $note->content }}</p>

                @if ($note->tagList() !== [])
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($note->tagList() as $tag)
                            <button type="button" onclick="filterNotesByTag('{{ mb_strtolower($tag) }}')"
                                    class="rounded-full border border-nova-sky/25 bg-nova-sky/10 px-2.5 py-0.5 text-xs text-nova-sky2 transition hover:border-nova-sky">
                                #{{ $tag }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <form id="edit-note-{{ $note->id }}" method="POST" action="{{ route('dashboard.notes.update', $note) }}" class="mt-3 hidden space-y-2 border-t border-nova-border pt-3">
                    @csrf
                    @method('PUT')
                    <input type="text" name="title" value="{{ $note->title }}" placeholder="Judul" class="nv-input w-full px-3 py-2 text-xs">
                    <textarea name="content" rows="3" required class="nv-input w-full px-3 py-2 text-xs">{{ $note->content }}</textarea>
                    <input type="text" name="tags" value="{{ $note->tags }}" placeholder="Tags" class="nv-input w-full px-3 py-2 text-xs">
                    <button type="submit" class="rounded-lg bg-nova-green px-3.5 py-2 text-xs font-semibold text-nova-accent">
                        Simpan Perubahan
                    </button>
                </form>
            </div>
        @empty
            <div class="col-span-full py-10 text-center text-xs text-nova-text3">
                Belum ada catatan{{ $noteSearch !== '' ? " untuk \"{$noteSearch}\"" : '' }}.
            </div>
        @endforelse
    </div>
</div>

<script>
    function filterNotesByTag(tag) {
        document.querySelectorAll('.note-tag-btn').forEach((btn) => {
            const active = btn.dataset.noteTag === tag;
            btn.className = `note-tag-btn shrink-0 rounded-full border px-3 py-1 text-[11px] font-medium transition ${
                active
                    ? 'border-nova-sky bg-nova-sky4 text-nova-sky2'
                    : 'border-nova-border bg-nova-bg3 text-nova-text2 hover:border-nova-border2 hover:text-nova-text'
            }`;
        });

        document.querySelectorAll('[data-note-card]').forEach((card) => {
            if (tag === '__all__') {
                card.classList.remove('hidden');
                return;
            }
            const tags = (card.dataset.noteTags || '').split(',');
            card.classList.toggle('hidden', !tags.includes(tag));
        });
    }
</script>
