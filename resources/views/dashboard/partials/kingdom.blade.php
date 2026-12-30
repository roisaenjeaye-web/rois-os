<div class="space-y-6">
    <div class="rs-card rs-cinema-sheen relative overflow-hidden p-5">
        <img src="/media/studio-command.jpg" alt="" aria-hidden="true" class="rs-media-bg opacity-35">
        <div class="rs-media-scrim"></div>
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <div>
                <span class="rs-pill rs-pill-brass rs-mono">KINGDOM JOCKEY · SYNC</span>
                <h2 class="mt-2 text-lg font-bold text-[var(--rs-ink)]">Operasional &amp; Omzet Bisnis</h2>
                <p class="mt-0.5 text-xs text-[var(--rs-muted)]">Terhubung otomatis via webhook dari database <code>rok-db</code>.</p>
            </div>
            <form method="POST" action="{{ route('sso.launch', 'rok-db') }}" class="m-0">@csrf
                <button type="submit" data-loading-label="Membuka…" class="rs-btn-primary px-3.5 py-2 text-xs">Buka Panel RoK (SSO) →</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="nv-subcard p-4">
            <p class="text-xs text-nova-text2">Order Aktif (Open / Progress)</p>
            <p class="font-display mt-2 text-2xl font-extrabold text-nova-amber">{{ $kingdomSummary['open_count'] }}</p>
        </div>

        <div class="nv-subcard p-4">
            <p class="text-xs text-nova-text2">Omzet Minggu Ini</p>
            <p class="font-display mt-2 text-2xl font-extrabold text-nova-green">Rp {{ number_format($kingdomSummary['week_amount'], 0, ',', '.') }}</p>
        </div>

        <div class="nv-subcard p-4">
            <p class="text-xs text-nova-text2">Omzet Bulan Ini</p>
            <p class="font-display mt-2 text-2xl font-extrabold text-nova-text">Rp {{ number_format($kingdomSummary['month_amount'], 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="nv-subcard flex flex-wrap items-center justify-between gap-3 p-4">
        <div>
            <h2 class="font-display text-sm font-bold text-nova-text">Bridge Website Kingdom Jockey</h2>
            <p class="mt-0.5 text-xs text-nova-text2">
                Webhook Endpoint: <code class="text-nova-sky2">POST {{ url('/api/kingdom-jockey/webhook') }}</code>
                (header <code class="text-nova-text">X-KJ-Secret</code> atau <code class="text-nova-text">X-Cron-Secret</code>)
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($kingdomUrl !== '')
                <a href="{{ $kingdomUrl }}" target="_blank" rel="noopener" class="nv-btn-ghost inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-medium">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10" />
                        <line x1="2" y1="12" x2="22" y2="12" />
                        <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
                    </svg>
                    <span>Website KJ</span>
                </a>
            @endif
            @if ($kingdomAdminUrl !== '')
                <a href="{{ $kingdomAdminUrl }}" target="_blank" rel="noopener" class="rs-btn-ghost inline-flex items-center gap-1.5 px-3.5 py-2 text-xs">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 4l3 12h14l3-12-6 7-4-7-4 7-6-7z" />
                    </svg>
                    <span>Admin Panel KJ</span>
                </a>
            @endif
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="font-display text-base font-bold text-nova-text">Daftar Order &amp; Event Kingdom Jockey</h3>
            <p class="text-xs text-nova-text2">Otomatis sinkron dari webhook atau input manual di Input Center</p>
        </div>
        <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'kingdom']) }}" class="rs-btn-ghost inline-flex items-center gap-1.5 px-3.5 py-2 text-xs">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>Tambah Order KJ</span>
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-nova-border text-[11px] uppercase tracking-wider text-nova-text3">
                <tr>
                    <th class="py-3 pr-4">Waktu (WIB)</th>
                    <th class="py-3 pr-4">Order / Event</th>
                    <th class="py-3 pr-4">Nominal</th>
                    <th class="py-3 pr-4">Status</th>
                    <th class="py-3 pr-4">Catatan</th>
                    <th class="py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-nova-border/70">
                @forelse ($kingdomEvents as $event)
                    <tr class="transition duration-300 hover:bg-nova-bg3/60">
                        <td class="py-3 pr-4 font-mono text-xs text-nova-text2">{{ $event->occurred_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                        <td class="py-3 pr-4 font-medium text-nova-text">
                            {{ $event->title }}
                            @if ($event->payload_url)
                                <a href="{{ $event->payload_url }}" target="_blank" rel="noopener" class="ml-1.5 text-xs text-nova-sky hover:text-nova-sky2">&nearr; Detail</a>
                            @endif
                        </td>
                        <td class="py-3 pr-4 font-display font-bold text-nova-green">Rp {{ number_format($event->amount, 0, ',', '.') }}</td>
                        <td class="py-3 pr-4">
                            <span class="rounded-full border px-2.5 py-0.5 text-[11px] uppercase {{ $event->status === 'done' ? 'border-nova-green/30 bg-nova-green/10 text-nova-green' : ($event->status === 'in_progress' ? 'border-nova-sky/30 bg-nova-sky/10 text-nova-sky2' : 'border-nova-amber/30 bg-nova-amber/10 text-nova-amber') }}">
                                {{ $event->status }}
                            </span>
                        </td>
                        <td class="py-3 pr-4 text-nova-text2">{{ $event->notes ?: '-' }}</td>
                        <td class="py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <form method="POST" action="{{ route('dashboard.kingdom.toggle', $event) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="nv-btn-ghost inline-flex items-center gap-1 px-2.5 py-1.5 text-xs">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="23 4 23 10 17 10" />
                                            <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10" />
                                        </svg>
                                        <span>Status</span>
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('dashboard.kingdom.destroy', $event) }}" data-confirm="Hapus order {{ $event->title }}?">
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
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-10 text-center text-xs text-nova-text3">Belum ada order/event Kingdom Jockey.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
