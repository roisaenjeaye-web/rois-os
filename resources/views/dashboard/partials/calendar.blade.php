<div class="space-y-5">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-2.5 text-xs">
            <span class="font-semibold uppercase tracking-wider text-nova-text3">Legenda:</span>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-nova-sky/30 bg-nova-sky/10 px-2.5 py-1 text-nova-sky2">
                <span class="h-2 w-2 rounded-full bg-[#3b82f6]"></span> Jadwal Kuliah
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-nova-green/30 bg-nova-green/10 px-2.5 py-1 text-nova-green">
                <span class="h-2 w-2 rounded-full bg-[#10b981]"></span> Perawatan Cupang
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-nova-red/30 bg-nova-red/10 px-2.5 py-1 text-nova-red">
                <span class="h-2 w-2 rounded-full bg-[#ef4444]"></span> Tugas Pending
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-nova-border bg-nova-bg3 px-2.5 py-1 text-nova-text2">
                <span class="h-2 w-2 rounded-full bg-[#64748b]"></span> Tugas Selesai
            </span>
        </div>

        @if ($calendarIcsUrl)
            <div class="nv-subcard flex flex-wrap items-center gap-2 px-3 py-2">
                <span class="text-xs font-medium text-nova-text2">Feed .ics HP:</span>
                <input
                    id="ics-feed-url"
                    type="password"
                    readonly
                    value="{{ $calendarIcsUrl }}"
                    class="nv-input w-40 px-2.5 py-1.5 text-xs sm:w-56"
                >
                <button type="button" onclick="copyIcsUrl(this)" class="rs-btn-ghost px-3 py-1.5 text-xs">
                    Salin URL
                </button>
                <a href="{{ $calendarIcsUrl }}" target="_blank" rel="noopener" class="nv-btn-ghost px-3 py-1.5 text-xs">
                    Unduh .ics
                </a>
            </div>
        @else
            <p class="text-xs text-nova-amber">Atur <code>CRON_SECRET</code> di env untuk mengaktifkan feed <code>/api/calendar.ics</code>.</p>
        @endif
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-[var(--rs-muted)]">Klik tanggal atau seret rentang hari untuk ringkas jadwal ke WhatsApp.</p>
        <button type="button" onclick="toggleRow('waSharePanel')" class="rs-btn-ghost px-3 py-1.5 text-xs">
            Bagikan ke WhatsApp &amp; .ics ▾
        </button>
    </div>

    {{-- Share / Copy Jadwal WhatsApp dengan Rentang Waktu --}}
    <div id="waSharePanel" class="nv-subcard hidden space-y-4 p-4 sm:p-5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-display text-base font-bold text-nova-text">Salin Jadwal untuk WhatsApp (Custom Rentang Waktu)</h2>
                <p class="text-xs text-nova-text2">
                    Pilih rentang tanggal (atau seret langsung di kalender), lalu salin jadwal atau jam luang siap kirim ke WhatsApp.
                </p>
            </div>
            <span id="waShareCountBadge" class="inline-flex items-center self-start rounded-full border border-nova-green/30 bg-nova-green/10 px-2.5 py-0.5 text-[11px] font-semibold text-nova-green">
                {{ $calendarShareInitial['event_count'] }} agenda ditemukan
            </span>
        </div>

        {{-- Presets + Custom Date Range --}}
        <div class="grid grid-cols-1 gap-3 lg:grid-cols-12">
            <div class="flex flex-wrap items-center gap-1.5 lg:col-span-6">
                <button type="button" onclick="applySharePreset('today')" class="nv-btn-ghost px-2.5 py-1.5 text-xs font-medium">Hari Ini</button>
                <button type="button" onclick="applySharePreset('tomorrow')" class="nv-btn-ghost px-2.5 py-1.5 text-xs font-medium">Besok</button>
                <button type="button" onclick="applySharePreset('7d')" class="nv-btn-ghost px-2.5 py-1.5 text-xs font-medium">7 Hari</button>
                <button type="button" onclick="applySharePreset('week')" class="nv-btn-ghost px-2.5 py-1.5 text-xs font-medium">Minggu Ini</button>
                <button type="button" onclick="applySharePreset('month')" class="nv-btn-ghost px-2.5 py-1.5 text-xs font-medium">Bulan Ini</button>
            </div>

            <div class="grid grid-cols-2 gap-2.5 lg:col-span-6">
                <div>
                    <label for="shareStartDate" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-nova-text3">Dari Tanggal</label>
                    <input type="date" id="shareStartDate" value="{{ $calendarShareInitial['start'] }}" onchange="refreshWaSharePreview()" class="nv-input w-full px-3 py-1.5 text-xs">
                </div>
                <div>
                    <label for="shareEndDate" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-nova-text3">Sampai Tanggal</label>
                    <input type="date" id="shareEndDate" value="{{ $calendarShareInitial['end'] }}" onchange="refreshWaSharePreview()" class="nv-input w-full px-3 py-1.5 text-xs">
                </div>
            </div>
        </div>

        {{-- Filters & Format Mode --}}
        <div class="flex flex-col gap-3 border-y border-nova-border py-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-3 text-xs text-nova-text">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-nova-text3">Sertakan:</span>
                <label class="inline-flex cursor-pointer items-center gap-1.5">
                    <input type="checkbox" name="shareModules[]" value="schedule" checked onchange="refreshWaSharePreview()" class="h-3.5 w-3.5 rounded border-nova-border2 bg-nova-bg text-nova-sky">
                    <span>Jadwal Kuliah</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-1.5">
                    <input type="checkbox" name="shareModules[]" value="task" checked onchange="refreshWaSharePreview()" class="h-3.5 w-3.5 rounded border-nova-border2 bg-nova-bg text-nova-sky">
                    <span>Tugas Pending</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-1.5">
                    <input type="checkbox" name="shareModules[]" value="betta" onchange="refreshWaSharePreview()" class="h-3.5 w-3.5 rounded border-nova-border2 bg-nova-bg text-nova-sky">
                    <span>Perawatan Cupang</span>
                </label>
            </div>

            <div class="inline-flex items-center gap-1 self-start rounded-xl border border-nova-border bg-nova-bg2 p-1">
                <button type="button" data-share-mode="agenda" onclick="setShareMode('agenda')" class="wa-mode-btn rounded-lg bg-nova-sky4 px-3 py-1 text-xs font-semibold text-nova-sky2 transition">
                    Daftar Agenda
                </button>
                <button type="button" data-share-mode="free" onclick="setShareMode('free')" class="wa-mode-btn rounded-lg px-3 py-1 text-xs font-semibold text-nova-text2 transition hover:text-nova-text">
                    Jam Sibuk &amp; Luang
                </button>
            </div>
        </div>

        {{-- Live Preview + Copy/WA Actions --}}
        <div class="space-y-2.5">
            <textarea
                id="waSharePreview"
                rows="8"
                readonly
                class="nv-input w-full px-3.5 py-2.5 font-mono text-xs leading-relaxed text-nova-text"
            >{{ $calendarShareInitial['text'] }}</textarea>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-[11px] text-nova-text3">Format sudah rapi pakai tebal (*...*) siap tempel di chat WhatsApp.</p>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="copyWaShareText(this)" class="nv-btn-primary px-4 py-2 text-xs">
                        Salin Teks WA
                    </button>
                    <a
                        id="waDirectSendBtn"
                        href="{{ $calendarShareInitial['whatsapp_url'] }}"
                        target="_blank"
                        rel="noopener"
                        class="rounded-xl border border-nova-green/40 bg-nova-green/15 px-4 py-2 text-xs font-semibold text-nova-green transition hover:bg-nova-green/25"
                    >
                        Kirim ke WhatsApp &nearr;
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="nv-subcard p-3 sm:p-4">
        <div id="rois-calendar"></div>
    </div>
</div>

{{-- Event Detail Modal --}}
<div
    id="calendar-event-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/45 p-4 backdrop-blur-md dark:bg-black/65"
    onclick="if (event.target === this) closeCalendarModal()"
>
    <div class="nv-card w-full max-w-md p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span id="modal-category-badge" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"></span>
                <h3 id="modal-title" class="font-display mt-2 text-lg font-bold text-nova-text"></h3>
            </div>
            <button type="button" onclick="closeCalendarModal()" class="nv-btn-ghost px-2.5 py-1 text-xs">✕</button>
        </div>

        <div class="mt-4 space-y-2.5 text-sm">
            <div class="nv-subcard p-3">
                <p class="text-[11px] uppercase tracking-wider text-nova-text3">Waktu / Jadwal</p>
                <p id="modal-time" class="mt-1 font-mono text-xs text-nova-text"></p>
            </div>

            <div class="nv-subcard p-3">
                <p class="text-[11px] uppercase tracking-wider text-nova-text3">Catatan / Detail</p>
                <p id="modal-notes" class="mt-1 text-sm text-nova-text2"></p>
                <a id="modal-link" href="#" target="_blank" rel="noopener" class="mt-2 hidden inline-block text-xs text-nova-sky hover:text-nova-sky2">
                    ↗ Buka Tautan
                </a>
            </div>
        </div>

        <div class="mt-5 flex items-center justify-end gap-2">
            <form id="calendar-action-form" method="POST" action="" class="hidden">
                @csrf
                @method('PATCH')
                <input type="hidden" name="redirect_tab" value="calendar">
                <button type="submit" class="rounded-xl bg-nova-green px-4 py-2 text-xs font-semibold text-nova-accent transition hover:opacity-90">
                    Tandai Selesai
                </button>
            </form>
            <button type="button" onclick="closeCalendarModal()" class="nv-btn-ghost px-4 py-2 text-xs font-medium">
                Tutup
            </button>
        </div>
    </div>
</div>

<style>
    #rois-calendar {
        --fc-border-color: var(--border);
        --fc-page-bg-color: transparent;
        --fc-neutral-bg-color: var(--bg3);
        --fc-list-event-hover-bg-color: var(--bg4);
        --fc-today-bg-color: rgb(var(--nv-sky) / 0.11);
        --fc-button-bg-color: var(--bg2);
        --fc-button-border-color: var(--border2);
        --fc-button-text-color: var(--text);
        --fc-button-hover-bg-color: var(--bg3);
        --fc-button-hover-border-color: var(--sky);
        --fc-button-active-bg-color: var(--sky4);
        --fc-button-active-border-color: var(--sky);
        font-size: 0.85rem;
    }
    #rois-calendar .fc-toolbar { flex-wrap: wrap; gap: 0.5rem; }
    #rois-calendar .fc-toolbar-title {
        font-family: var(--rois-font-sans);
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--text);
    }
    #rois-calendar .fc-col-header-cell-cushion,
    #rois-calendar .fc-daygrid-day-number,
    #rois-calendar .fc-list-day-text,
    #rois-calendar .fc-list-day-side-text {
        color: var(--text2);
    }
    #rois-calendar .fc-event {
        cursor: pointer;
        border-radius: 0.45rem;
        padding: 2px 5px;
        font-size: 0.74rem;
        transition: transform 0.25s var(--silk);
    }
    #rois-calendar .fc-event:hover { transform: translateY(-1px); }
</style>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
    let currentShareMode = 'agenda';
    const calendarShareEndpoint = @json(route('dashboard.calendar-share'));
    const serverTodayStr = @json($now->format('Y-m-d'));

    function addDaysToYmd(ymd, days) {
        const [y, m, d] = ymd.split('-').map(Number);
        const dt = new Date(Date.UTC(y, m - 1, d));
        dt.setUTCDate(dt.getUTCDate() + days);
        return dt.toISOString().slice(0, 10);
    }

    function applySharePreset(preset) {
        const startEl = document.getElementById('shareStartDate');
        const endEl = document.getElementById('shareEndDate');
        if (!startEl || !endEl) return;

        let start = serverTodayStr;
        let end = serverTodayStr;

        if (preset === 'tomorrow') {
            start = addDaysToYmd(serverTodayStr, 1);
            end = start;
        } else if (preset === '7d') {
            start = serverTodayStr;
            end = addDaysToYmd(serverTodayStr, 6);
        } else if (preset === 'week') {
            const [y, m, d] = serverTodayStr.split('-').map(Number);
            const dt = new Date(Date.UTC(y, m - 1, d));
            const day = dt.getUTCDay();
            const diffToMonday = day === 0 ? -6 : 1 - day;
            dt.setUTCDate(dt.getUTCDate() + diffToMonday);
            start = dt.toISOString().slice(0, 10);
            end = addDaysToYmd(start, 6);
        } else if (preset === 'month') {
            const [y, m] = serverTodayStr.split('-').map(Number);
            const first = new Date(Date.UTC(y, m - 1, 1));
            const last = new Date(Date.UTC(y, m, 0));
            start = first.toISOString().slice(0, 10);
            end = last.toISOString().slice(0, 10);
        }

        startEl.value = start;
        endEl.value = end;
        refreshWaSharePreview();
    }

    function setShareMode(mode) {
        currentShareMode = mode;
        document.querySelectorAll('.wa-mode-btn').forEach((btn) => {
            const active = btn.dataset.shareMode === mode;
            btn.classList.toggle('bg-nova-sky4', active);
            btn.classList.toggle('text-nova-sky2', active);
            btn.classList.toggle('text-nova-text2', !active);
        });
        refreshWaSharePreview();
    }

    async function refreshWaSharePreview() {
        const startEl = document.getElementById('shareStartDate');
        const endEl = document.getElementById('shareEndDate');
        const previewEl = document.getElementById('waSharePreview');
        const badgeEl = document.getElementById('waShareCountBadge');
        const waBtn = document.getElementById('waDirectSendBtn');
        if (!startEl || !endEl || !previewEl) return;

        const checkedModules = Array.from(document.querySelectorAll('input[name="shareModules[]"]:checked'))
            .map((cb) => cb.value);

        const params = new URLSearchParams({
            start_date: startEl.value || serverTodayStr,
            end_date: endEl.value || startEl.value || serverTodayStr,
            modules: checkedModules.length ? checkedModules.join(',') : 'schedule',
            mode: currentShareMode,
        });

        try {
            const response = await fetch(`${calendarShareEndpoint}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' },
            });
            if (!response.ok) return;
            const data = await response.json();
            if (typeof data.text === 'string') {
                previewEl.value = data.text;
            }
            if (badgeEl && typeof data.event_count === 'number') {
                badgeEl.textContent = `${data.event_count} agenda ditemukan`;
            }
            if (waBtn && typeof data.whatsapp_url === 'string') {
                waBtn.href = data.whatsapp_url;
            }
        } catch (err) {
            console.error(err);
        }
    }

    function copyWaShareText(btn) {
        const previewEl = document.getElementById('waSharePreview');
        if (!previewEl) return;

        const showDone = () => {
            const old = btn.textContent;
            btn.textContent = 'Tersalin untuk WA!';
            if (typeof window.showToast === 'function') {
                window.showToast('Jadwal berhasil disalin untuk WhatsApp.');
            }
            setTimeout(() => { btn.textContent = old; }, 2000);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(previewEl.value).then(showDone);
        } else {
            previewEl.select();
            document.execCommand('copy');
            showDone();
        }
    }

    function copyIcsUrl(btn) {
        const input = document.getElementById('ics-feed-url');
        if (!input) return;
        navigator.clipboard.writeText(input.value).then(() => {
            const old = btn.textContent;
            btn.textContent = 'Tersalin!';
            if (typeof window.showToast === 'function') {
                window.showToast('URL feed kalender .ics berhasil disalin.');
            }
            setTimeout(() => { btn.textContent = old; }, 1800);
        });
    }

    function openCalendarModal(event) {
        const props = event.extendedProps || {};
        const modal = document.getElementById('calendar-event-modal');
        const badge = document.getElementById('modal-category-badge');
        const title = document.getElementById('modal-title');
        const time = document.getElementById('modal-time');
        const notes = document.getElementById('modal-notes');
        const link = document.getElementById('modal-link');
        const actionForm = document.getElementById('calendar-action-form');

        badge.textContent = props.category_label || 'Agenda';
        badge.style.backgroundColor = (event.backgroundColor || '#3B82F6') + '22';
        badge.style.color = 'var(--text)';
        badge.style.border = '1px solid ' + (event.backgroundColor || '#3B82F6');

        title.textContent = props.raw_title || event.title;
        time.textContent = props.time_label || '-';
        notes.textContent = props.notes || '-';

        if (props.link) {
            link.href = props.link;
            link.classList.remove('hidden');
        } else {
            link.classList.add('hidden');
        }

        if (props.can_mark_done && props.action_url) {
            actionForm.action = props.action_url;
            actionForm.classList.remove('hidden');
        } else {
            actionForm.action = '';
            actionForm.classList.add('hidden');
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeCalendarModal() {
        const modal = document.getElementById('calendar-event-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeCalendarModal();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const calendarEl = document.getElementById('rois-calendar');
        if (!calendarEl || typeof FullCalendar === 'undefined') {
            return;
        }

        const isMobile = window.innerWidth < 640;
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: isMobile ? 'listWeek' : 'dayGridMonth',
            firstDay: 1,
            height: 'auto',
            nowIndicator: true,
            dayMaxEvents: 4,
            selectable: true,
            selectMirror: true,
            select: function (info) {
                const startEl = document.getElementById('shareStartDate');
                const endEl = document.getElementById('shareEndDate');
                if (startEl && endEl) {
                    startEl.value = info.startStr.slice(0, 10);
                    endEl.value = addDaysToYmd(info.endStr.slice(0, 10), -1);
                    refreshWaSharePreview();
                }
            },
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,listWeek'
            },
            buttonText: {
                today: 'Hari Ini',
                month: 'Bulan',
                week: 'Minggu',
                list: 'Daftar'
            },
            eventTimeFormat: {
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            },
            events: @json(route('dashboard.calendar-events')),
            eventClick: function (info) {
                info.jsEvent.preventDefault();
                openCalendarModal(info.event);
            }
        });

        calendar.render();
    });
</script>
