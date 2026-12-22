<?php

namespace App\Services;

use App\Models\BettaSchedule;
use App\Models\ClassSchedule;
use App\Models\Task;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;

class CalendarService
{
    /**
     * @var array<string, int>
     */
    private const DAY_OFFSETS = [
        'monday' => 0,
        'tuesday' => 1,
        'wednesday' => 2,
        'thursday' => 3,
        'friday' => 4,
        'saturday' => 5,
        'sunday' => 6,
    ];

    /**
     * @var array<string, string>
     */
    private const ICS_BYDAY = [
        'monday' => 'MO',
        'tuesday' => 'TU',
        'wednesday' => 'WE',
        'thursday' => 'TH',
        'friday' => 'FR',
        'saturday' => 'SA',
        'sunday' => 'SU',
    ];

    /**
     * @var array<string, string>
     */
    private const ID_DAYS = [
        'monday' => 'Senin',
        'tuesday' => 'Selasa',
        'wednesday' => 'Rabu',
        'thursday' => 'Kamis',
        'friday' => 'Jumat',
        'saturday' => 'Sabtu',
        'sunday' => 'Minggu',
    ];

    /**
     * @var array<int, string>
     */
    private const ID_MONTHS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /**
     * @param  list<string>  $modules
     * @return array{start: string, end: string, mode: string, event_count: int, text: string, whatsapp_url: string}
     */
    public function buildShareSummary(
        Carbon $rangeStart,
        Carbon $rangeEnd,
        array $modules = ['schedule', 'task'],
        string $mode = 'agenda',
    ): array {
        $start = $rangeStart->copy()->timezone('Asia/Jakarta')->startOfDay();
        $end = $rangeEnd->copy()->timezone('Asia/Jakarta')->endOfDay();

        if ($end->lt($start)) {
            $end = $start->copy()->endOfDay();
        }

        if ($start->diffInDays($end) > 95) {
            $end = $start->copy()->addDays(95)->endOfDay();
        }

        $now = now('Asia/Jakarta');
        $allowedModules = ['schedule', 'task', 'betta'];
        $selectedModules = array_values(array_intersect($allowedModules, $modules));
        if ($selectedModules === []) {
            $selectedModules = ['schedule', 'task'];
        }

        $normalizedMode = in_array($mode, ['agenda', 'free'], true) ? $mode : 'agenda';

        $schedules = in_array('schedule', $selectedModules, true)
            ? ClassSchedule::query()->active()->orderBy('start_time')->get()
            : collect();

        $tasksByDate = in_array('task', $selectedModules, true)
            ? Task::query()
                ->pending()
                ->whereBetween('deadline', [$start, $end])
                ->orderBy('deadline')
                ->get()
                ->groupBy(fn (Task $task): string => $task->deadline->copy()->timezone('Asia/Jakarta')->format('Y-m-d'))
            : collect();

        $bettaByDate = [];
        if (in_array('betta', $selectedModules, true)) {
            $bettaSchedules = BettaSchedule::query()->active()->orderBy('id')->get();
            foreach ($bettaSchedules as $betta) {
                foreach ($this->projectBettaDates($betta, $start, $end, $now) as $date) {
                    $bettaByDate[$date->format('Y-m-d')][] = $betta;
                }
            }
        }

        $rangeLabel = $start->isSameDay($end)
            ? $this->formatIndonesianDate($start)
            : $this->formatIndonesianDate($start, false).' - '.$this->formatIndonesianDate($end, false);

        $daysCount = (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1;
        $showEmptyDays = $daysCount <= 14;
        $eventCount = 0;

        $lines = [];
        $lines[] = $normalizedMode === 'free'
            ? "*Ketersediaan Waktu Rois ({$rangeLabel} WIB)*"
            : "*Jadwal Rois ({$rangeLabel} WIB)*";

        if ($normalizedMode === 'free') {
            $lines[] = 'Rentang cek harian: 07:00 - 22:00 WIB';
        }

        $hasAnyDayBlock = false;
        $period = CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay());

        foreach ($period as $day) {
            $dateKey = $day->format('Y-m-d');
            $dayName = mb_strtolower($day->englishDayOfWeek);

            $daySchedules = $schedules->filter(fn (ClassSchedule $item): bool => $item->day_of_week === $dayName)->values();
            $dayTasks = $tasksByDate->get($dateKey, collect());
            $dayBettas = $bettaByDate[$dateKey] ?? [];

            $dayItemCount = $daySchedules->count() + $dayTasks->count() + count($dayBettas);
            $eventCount += $dayItemCount;

            if ($normalizedMode === 'agenda' && ! $showEmptyDays && $dayItemCount === 0) {
                continue;
            }

            if ($normalizedMode === 'free' && ! $showEmptyDays && $daySchedules->isEmpty() && $dayTasks->isEmpty()) {
                continue;
            }

            $hasAnyDayBlock = true;
            $lines[] = '';
            $lines[] = '*'.$this->formatIndonesianDate($day).'*';

            if ($normalizedMode === 'free') {
                $busyIntervals = [];
                $busyLabels = [];

                foreach ($daySchedules as $cls) {
                    $startStr = mb_substr((string) $cls->start_time, 0, 5);
                    $endStr = mb_substr((string) $cls->end_time, 0, 5);
                    $busyLabels[] = "{$startStr}-{$endStr} ({$cls->course_name})";

                    $sMin = $this->timeToMinutes($startStr);
                    $eMin = $this->timeToMinutes($endStr);
                    $clampedStart = max(420, $sMin);
                    $clampedEnd = min(1320, $eMin);
                    if ($clampedEnd > $clampedStart) {
                        $busyIntervals[] = [$clampedStart, $clampedEnd];
                    }
                }

                $freeSlots = $this->computeFreeSlots($busyIntervals, 420, 1320);

                if ($busyIntervals === []) {
                    $lines[] = '- Luang: 07:00 - 22:00 WIB (Kosong seharian)';
                } else {
                    $lines[] = $freeSlots === []
                        ? '- Luang: Penuh pada rentang 07:00 - 22:00 WIB'
                        : '- Luang: '.implode(', ', $freeSlots).' WIB';
                    $lines[] = '- Sibuk: '.implode('; ', $busyLabels);
                }

                foreach ($dayTasks as $task) {
                    $dl = $task->deadline->copy()->timezone('Asia/Jakarta')->format('H:i');
                    $lines[] = "- Deadline {$dl} WIB: {$task->title}";
                }

                continue;
            }

            if ($dayItemCount === 0) {
                $lines[] = '- Jadwal kosong / belum ada agenda';

                continue;
            }

            foreach ($daySchedules as $cls) {
                $startStr = mb_substr((string) $cls->start_time, 0, 5);
                $endStr = mb_substr((string) $cls->end_time, 0, 5);
                $loc = $cls->room_or_link ? " ({$cls->room_or_link})" : '';
                $lines[] = "- {$startStr} - {$endStr} WIB | [Kuliah] {$cls->course_name}{$loc}";
            }

            foreach ($dayTasks as $task) {
                $dl = $task->deadline->copy()->timezone('Asia/Jakarta')->format('H:i');
                $source = ucfirst($task->source);
                $lines[] = "- {$dl} WIB | [Tugas {$source}] {$task->title}";
            }

            foreach ($dayBettas as $betta) {
                $lines[] = "- Harian | [Cupang] {$betta->tank_name} ({$betta->activityLabel()})";
            }
        }

        if (! $hasAnyDayBlock) {
            $lines[] = '';
            $lines[] = 'Tidak ada agenda terjadwal pada rentang tanggal ini (waktu luang).';
        } elseif (! $showEmptyDays) {
            $lines[] = '';
            $lines[] = '_Tanggal lain pada rentang ini tidak memiliki agenda._';
        }

        $text = implode("\n", $lines);

        return [
            'start' => $start->format('Y-m-d'),
            'end' => $end->format('Y-m-d'),
            'mode' => $normalizedMode,
            'event_count' => $eventCount,
            'text' => $text,
            'whatsapp_url' => 'https://wa.me/?text='.rawurlencode($text),
        ];
    }

    protected function formatIndonesianDate(Carbon $date, bool $withDayName = true): string
    {
        $dayKey = mb_strtolower($date->englishDayOfWeek);
        $dayLabel = self::ID_DAYS[$dayKey] ?? $date->englishDayOfWeek;
        $monthLabel = self::ID_MONTHS[$date->month] ?? $date->format('M');
        $datePart = "{$date->day} {$monthLabel} {$date->year}";

        return $withDayName ? "{$dayLabel}, {$datePart}" : $datePart;
    }

    protected function timeToMinutes(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm) + [0, 0]);

        return ($h * 60) + $m;
    }

    protected function minutesToTime(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * @param  list<array{0: int, 1: int}>  $busyIntervals
     * @return list<string>
     */
    protected function computeFreeSlots(array $busyIntervals, int $windowStart, int $windowEnd): array
    {
        if ($busyIntervals === []) {
            return [$this->minutesToTime($windowStart).' - '.$this->minutesToTime($windowEnd)];
        }

        usort($busyIntervals, fn (array $a, array $b): int => $a[0] <=> $b[0] ?: $a[1] <=> $b[1]);

        $merged = [];
        foreach ($busyIntervals as $slot) {
            if ($merged === [] || $slot[0] > $merged[count($merged) - 1][1]) {
                $merged[] = $slot;
            } else {
                $merged[count($merged) - 1][1] = max($merged[count($merged) - 1][1], $slot[1]);
            }
        }

        $free = [];
        $cursor = $windowStart;

        foreach ($merged as [$busyStart, $busyEnd]) {
            if ($busyStart > $cursor) {
                $free[] = $this->minutesToTime($cursor).' - '.$this->minutesToTime($busyStart);
            }
            $cursor = max($cursor, $busyEnd);
        }

        if ($windowEnd > $cursor) {
            $free[] = $this->minutesToTime($cursor).' - '.$this->minutesToTime($windowEnd);
        }

        return $free;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getDashboardEvents(Carbon $rangeStart, Carbon $rangeEnd): array
    {
        $start = $rangeStart->copy()->timezone('Asia/Jakarta')->startOfDay();
        $end = $rangeEnd->copy()->timezone('Asia/Jakarta')->endOfDay();

        if ($start->diffInDays($end) > 95) {
            $end = $start->copy()->addDays(95)->endOfDay();
        }

        $now = now('Asia/Jakarta');
        $events = [];

        $tasks = Task::query()
            ->whereBetween('deadline', [$start, $end])
            ->orderBy('deadline')
            ->get();

        foreach ($tasks as $task) {
            $deadline = $task->deadline->copy()->timezone('Asia/Jakarta');
            $isPending = $task->status === Task::STATUS_PENDING;

            $noteParts = ['Sumber: '.ucfirst($task->source)];
            if (! empty($task->link)) {
                $noteParts[] = "Link: {$task->link}";
            }

            $events[] = [
                'id' => "task-{$task->id}",
                'title' => "[Tugas] {$task->title}",
                'start' => $deadline->toIso8601String(),
                'allDay' => false,
                'color' => $isPending ? '#ef4444' : '#64748b',
                'borderColor' => $isPending ? '#dc2626' : '#475569',
                'textColor' => '#ffffff',
                'extendedProps' => [
                    'module' => 'task',
                    'category_label' => $isPending ? 'Tugas Pending' : 'Tugas Selesai',
                    'record_id' => $task->id,
                    'raw_title' => $task->title,
                    'status' => $task->status,
                    'time_label' => $deadline->format('d M Y H:i').' WIB',
                    'notes' => implode(' • ', $noteParts),
                    'link' => $task->link,
                    'can_mark_done' => $isPending,
                    'action_url' => route('dashboard.tasks.toggle', $task),
                ],
            ];
        }

        $schedules = ClassSchedule::query()
            ->active()
            ->orderBy('start_time')
            ->get();

        $period = CarbonPeriod::create($start, $end);

        foreach ($period as $day) {
            $dayName = mb_strtolower($day->englishDayOfWeek);

            foreach ($schedules as $schedule) {
                if ($schedule->day_of_week !== $dayName) {
                    continue;
                }

                $startTime = mb_substr((string) $schedule->start_time, 0, 5);
                $endTime = mb_substr((string) $schedule->end_time, 0, 5);
                $dateStr = $day->format('Y-m-d');

                $eventStart = Carbon::parse("{$dateStr} {$startTime}:00", 'Asia/Jakarta');
                $eventEnd = Carbon::parse("{$dateStr} {$endTime}:00", 'Asia/Jakarta');

                $events[] = [
                    'id' => "schedule-{$schedule->id}-{$dateStr}",
                    'title' => "[Kuliah] {$schedule->course_name}",
                    'start' => $eventStart->toIso8601String(),
                    'end' => $eventEnd->toIso8601String(),
                    'allDay' => false,
                    'color' => '#3b82f6',
                    'borderColor' => '#2563eb',
                    'textColor' => '#ffffff',
                    'extendedProps' => [
                        'module' => 'schedule',
                        'category_label' => 'Jadwal Kuliah',
                        'record_id' => $schedule->id,
                        'raw_title' => $schedule->course_name,
                        'status' => 'active',
                        'time_label' => "{$schedule->dayLabel()}, {$startTime} - {$endTime} WIB",
                        'notes' => $schedule->room_or_link ? "Ruang / Link: {$schedule->room_or_link}" : 'Jadwal kuliah rutin mingguan',
                        'link' => filter_var($schedule->room_or_link, FILTER_VALIDATE_URL) ? $schedule->room_or_link : null,
                        'can_mark_done' => false,
                        'action_url' => null,
                    ],
                ];
            }
        }

        $bettaSchedules = BettaSchedule::query()
            ->active()
            ->orderBy('id')
            ->get();

        foreach ($bettaSchedules as $betta) {
            foreach ($this->projectBettaDates($betta, $start, $end, $now) as $date) {
                $dateStr = $date->format('Y-m-d');
                $doneToday = $date->isSameDay($now) && $betta->isDoneToday($now);

                $noteParts = ["Aktivitas: {$betta->activityLabel()}"];
                if (! empty($betta->notes)) {
                    $noteParts[] = $betta->notes;
                }
                if ($betta->last_done_at !== null) {
                    $noteParts[] = 'Terakhir: '.$betta->last_done_at->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB';
                }

                $events[] = [
                    'id' => "betta-{$betta->id}-{$dateStr}",
                    'title' => "[Cupang] {$betta->tank_name} - {$betta->activityLabel()}",
                    'start' => $dateStr,
                    'allDay' => true,
                    'color' => '#10b981',
                    'borderColor' => '#059669',
                    'textColor' => '#ffffff',
                    'extendedProps' => [
                        'module' => 'betta',
                        'category_label' => 'Perawatan Cupang',
                        'record_id' => $betta->id,
                        'raw_title' => "{$betta->tank_name} — {$betta->activityLabel()}",
                        'status' => $doneToday ? 'done_today' : 'scheduled',
                        'time_label' => $date->format('d M Y').' ('.$this->bettaScheduleSummary($betta).')',
                        'notes' => implode(' • ', $noteParts),
                        'link' => null,
                        'can_mark_done' => ! $doneToday,
                        'action_url' => route('dashboard.betta.done', $betta),
                    ],
                ];
            }
        }

        return $events;
    }

    public function generateIcsFeed(): string
    {
        $now = now('Asia/Jakarta');
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//rois-os//Calendar Feed//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:rois-os Jadwal & Tugas',
            'X-WR-TIMEZONE:Asia/Jakarta',
            'BEGIN:VTIMEZONE',
            'TZID:Asia/Jakarta',
            'BEGIN:STANDARD',
            'DTSTART:19700101T000000',
            'TZOFFSETFROM:+0700',
            'TZOFFSETTO:+0700',
            'TZNAME:WIB',
            'END:STANDARD',
            'END:VTIMEZONE',
        ];

        $pendingTasks = Task::query()
            ->pending()
            ->orderBy('deadline')
            ->get();

        foreach ($pendingTasks as $task) {
            $deadline = $task->deadline->copy()->timezone('Asia/Jakarta');
            $dtStart = $deadline->copy()->subMinutes(30);
            $dtStamp = ($task->updated_at ?? $now)->copy()->utc()->format('Ymd\THis\Z');
            $sourceLabel = ucfirst($task->source);

            $description = "Sumber: {$sourceLabel}\nDeadline: {$deadline->format('Y-m-d H:i')} WIB";
            if (! empty($task->link)) {
                $description .= "\nLink: {$task->link}";
            }

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = "UID:rois-os-task-{$task->id}@rois-os";
            $lines[] = "DTSTAMP:{$dtStamp}";
            $lines[] = 'DTSTART;TZID=Asia/Jakarta:'.$dtStart->format('Ymd\THis');
            $lines[] = 'DTEND;TZID=Asia/Jakarta:'.$deadline->format('Ymd\THis');
            $lines[] = 'SUMMARY:'.$this->escapeIcsText("[Tugas {$sourceLabel}] {$task->title}");
            $lines[] = 'DESCRIPTION:'.$this->escapeIcsText($description);
            if (! empty($task->link)) {
                $lines[] = 'URL:'.$task->link;
            }
            $lines[] = 'END:VEVENT';
        }

        $weekStart = $now->copy()->startOfWeek(CarbonInterface::MONDAY)->startOfDay();
        $schedules = ClassSchedule::query()
            ->active()
            ->orderBy('start_time')
            ->get();

        foreach ($schedules as $schedule) {
            $byDay = self::ICS_BYDAY[$schedule->day_of_week] ?? null;
            $offset = self::DAY_OFFSETS[$schedule->day_of_week] ?? null;

            if ($byDay === null || $offset === null) {
                continue;
            }

            $occurrenceDate = $weekStart->copy()->addDays($offset)->format('Y-m-d');
            $startTime = mb_substr((string) $schedule->start_time, 0, 5);
            $endTime = mb_substr((string) $schedule->end_time, 0, 5);

            $eventStart = Carbon::parse("{$occurrenceDate} {$startTime}:00", 'Asia/Jakarta');
            $eventEnd = Carbon::parse("{$occurrenceDate} {$endTime}:00", 'Asia/Jakarta');
            $dtStamp = ($schedule->updated_at ?? $now)->copy()->utc()->format('Ymd\THis\Z');

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = "UID:rois-os-class-{$schedule->id}@rois-os";
            $lines[] = "DTSTAMP:{$dtStamp}";
            $lines[] = 'DTSTART;TZID=Asia/Jakarta:'.$eventStart->format('Ymd\THis');
            $lines[] = 'DTEND;TZID=Asia/Jakarta:'.$eventEnd->format('Ymd\THis');
            $lines[] = "RRULE:FREQ=WEEKLY;BYDAY={$byDay}";
            $lines[] = 'SUMMARY:'.$this->escapeIcsText("[Kuliah] {$schedule->course_name}");
            if (! empty($schedule->room_or_link)) {
                $lines[] = 'LOCATION:'.$this->escapeIcsText($schedule->room_or_link);
            }
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        $foldedLines = array_map($this->foldIcsLine(...), $lines);

        return implode("\r\n", $foldedLines)."\r\n";
    }

    /**
     * @return list<Carbon>
     */
    protected function projectBettaDates(BettaSchedule $betta, Carbon $start, Carbon $end, Carbon $now): array
    {
        $dates = [];

        if ($betta->schedule_type === BettaSchedule::TYPE_WEEKLY) {
            $targetDay = ClassSchedule::normalizeDay((string) $betta->schedule_value);
            if ($targetDay === null) {
                return [];
            }

            foreach (CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay()) as $day) {
                if (mb_strtolower($day->englishDayOfWeek) === $targetDay) {
                    $dates[] = $day->copy();
                }
            }

            return $dates;
        }

        if ($betta->schedule_type === BettaSchedule::TYPE_INTERVAL) {
            $interval = max(1, (int) $betta->schedule_value);
            $today = $now->copy()->startOfDay();

            if ($betta->last_done_at === null) {
                $cursor = $today->copy();
            } else {
                $nextDue = $betta->last_done_at->copy()->timezone('Asia/Jakarta')->startOfDay()->addDays($interval);
                $cursor = $nextDue->lt($today) ? $today->copy() : $nextDue;
            }

            while ($cursor->lt($start->copy()->startOfDay())) {
                $cursor->addDays($interval);
            }

            while ($cursor->lte($end->copy()->startOfDay())) {
                $dates[] = $cursor->copy();
                $cursor->addDays($interval);
            }
        }

        return $dates;
    }

    protected function bettaScheduleSummary(BettaSchedule $betta): string
    {
        if ($betta->schedule_type === BettaSchedule::TYPE_INTERVAL) {
            return "Setiap {$betta->schedule_value} hari";
        }

        $day = ClassSchedule::normalizeDay((string) $betta->schedule_value);

        return 'Tiap '.(ClassSchedule::DAY_LABELS[$day] ?? ucfirst((string) $betta->schedule_value));
    }

    protected function escapeIcsText(string $text): string
    {
        $escaped = str_replace(
            ['\\', ';', ','],
            ['\\\\', '\;', '\,'],
            $text
        );

        return str_replace(["\r\n", "\n", "\r"], '\n', $escaped);
    }

    protected function foldIcsLine(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }

        $chunks = [];
        $current = '';

        foreach (mb_str_split($line) as $char) {
            $maxBytes = $chunks === [] ? 75 : 74;
            if (strlen($current.$char) > $maxBytes) {
                $chunks[] = $current;
                $current = $char;
            } else {
                $current .= $char;
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return implode("\r\n ", $chunks);
    }
}
