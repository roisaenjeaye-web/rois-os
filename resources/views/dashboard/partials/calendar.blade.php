<div class="space-y-5">
    {{-- Header, Legend & ICS Subscription --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-3 text-xs">
            <span class="font-semibold uppercase tracking-wider text-slate-400">Legenda:</span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-500/15 px-2.5 py-1 text-blue-300 ring-1 ring-blue-500/30">
                <span class="h-2 w-2 rounded-full bg-blue-500"></span> Jadwal Kuliah
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/15 px-2.5 py-1 text-emerald-300 ring-1 ring-emerald-500/30">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span> Perawatan Cupang
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-500/15 px-2.5 py-1 text-rose-300 ring-1 ring-rose-500/30">
                <span class="h-2 w-2 rounded-full bg-rose-500"></span> Tugas Pending
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-500/20 px-2.5 py-1 text-slate-300 ring-1 ring-slate-500/30">
                <span class="h-2 w-2 rounded-full bg-slate-500"></span> Tugas Selesai
            </span>
        </div>

        @if ($calendarIcsUrl)
            <div class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-800 bg-slate-950/70 px-3 py-2">
                <span class="text-xs font-medium text-slate-400">Feed .ics HP:</span>
                <input
                    id="ics-feed-url"
                    type="password"
                    readonly
                    value="{{ $calendarIcsUrl }}"
                    class="w-44 rounded-lg border border-slate-800 bg-slate-900 px-2 py-1 text-xs text-slate-300 focus:outline-none sm:w-56"
                >
                <button
                    type="button"
                    onclick="copyIcsUrl(this)"
                    class="rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-medium text-white transition hover:bg-indigo-500"
                >
                    Salin URL
                </button>
                <a
                    href="{{ $calendarIcsUrl }}"
                    target="_blank"
                    rel="noopener"
                    class="rounded-lg border border-slate-700 px-2.5 py-1 text-xs text-slate-200 hover:bg-slate-800"
                >
                    Unduh .ics
                </a>
            </div>
        @else
            <p class="text-xs text-amber-300">Atur <code>CRON_SECRET</code> di env untuk mengaktifkan feed <code>/api/calendar.ics</code>.</p>
        @endif
    </div>

    {{-- FullCalendar Container --}}
    <div class="rounded-2xl border border-slate-800 bg-slate-950/60 p-3 sm:p-4">
        <div id="rois-calendar"></div>
    </div>
</div>

{{-- Event Detail Modal --}}
<div
    id="calendar-event-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm"
    onclick="if (event.target === this) closeCalendarModal()"
>
    <div class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900 p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span id="modal-category-badge" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"></span>
                <h3 id="modal-title" class="mt-2 text-lg font-semibold text-white"></h3>
            </div>
            <button
                type="button"
                onclick="closeCalendarModal()"
                class="rounded-lg border border-slate-700 px-2.5 py-1 text-xs text-slate-300 hover:bg-slate-800"
            >
                ✕
            </button>
        </div>

        <div class="mt-4 space-y-2.5 text-sm">
            <div class="rounded-xl border border-slate-800 bg-slate-950/70 p-3">
                <p class="text-xs uppercase tracking-wider text-slate-400">Waktu / Jadwal</p>
                <p id="modal-time" class="mt-1 font-mono text-xs text-slate-200"></p>
            </div>

            <div class="rounded-xl border border-slate-800 bg-slate-950/70 p-3">
                <p class="text-xs uppercase tracking-wider text-slate-400">Catatan / Detail</p>
                <p id="modal-notes" class="mt-1 text-sm text-slate-300"></p>
                <a id="modal-link" href="#" target="_blank" rel="noopener" class="mt-2 hidden inline-block text-xs text-indigo-400 hover:underline">
                    ↗ Buka Tautan
                </a>
            </div>
        </div>

        <div class="mt-5 flex items-center justify-end gap-2">
            <form id="calendar-action-form" method="POST" action="" class="hidden">
                @csrf
                @method('PATCH')
                <input type="hidden" name="redirect_tab" value="calendar">
                <button
                    type="submit"
                    class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-500"
                >
                    ✅ Tandai Selesai
                </button>
            </form>
            <button
                type="button"
                onclick="closeCalendarModal()"
                class="rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-xs font-medium text-slate-200 hover:bg-slate-700"
            >
                Tutup
            </button>
        </div>
    </div>
</div>

<style>
    #rois-calendar {
        --fc-border-color: #1e293b;
        --fc-page-bg-color: transparent;
        --fc-neutral-bg-color: #0f172a;
        --fc-list-event-hover-bg-color: #1e293b;
        --fc-today-bg-color: rgba(99, 102, 241, 0.14);
        --fc-button-bg-color: #1e293b;
        --fc-button-border-color: #334155;
        --fc-button-text-color: #e2e8f0;
        --fc-button-hover-bg-color: #334155;
        --fc-button-hover-border-color: #475569;
        --fc-button-active-bg-color: #4f46e5;
        --fc-button-active-border-color: #6366f1;
        font-size: 0.85rem;
    }
    #rois-calendar .fc-toolbar-title {
        font-size: 1.05rem;
        font-weight: 700;
        color: #f8fafc;
    }
    #rois-calendar .fc-col-header-cell-cushion,
    #rois-calendar .fc-daygrid-day-number,
    #rois-calendar .fc-list-day-text,
    #rois-calendar .fc-list-day-side-text {
        color: #cbd5e1;
    }
    #rois-calendar .fc-event {
        cursor: pointer;
        border-radius: 0.45rem;
        padding: 1px 4px;
        font-size: 0.75rem;
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
    function copyIcsUrl(btn) {
        const input = document.getElementById('ics-feed-url');
        if (!input) return;
        navigator.clipboard.writeText(input.value).then(() => {
            const old = btn.textContent;
            btn.textContent = 'Tersalin!';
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
        badge.style.backgroundColor = (event.backgroundColor || '#475569') + '26';
        badge.style.color = '#f8fafc';
        badge.style.border = '1px solid ' + (event.backgroundColor || '#64748b');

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

        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            firstDay: 1,
            height: 'auto',
            nowIndicator: true,
            dayMaxEvents: 4,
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
