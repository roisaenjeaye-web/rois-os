<?php

namespace App\Services;

use App\Models\Task;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class ReminderStageService
{
    /**
     * Ordered strictly from earliest (H-30) to nearest (D-30).
     * Excludes recurring class schedules by design.
     *
     * @var array<string, array{seconds: int, label: string, urgent: bool, legacy_level: int}>
     */
    public const STAGES = [
        'h-30' => ['seconds' => 30 * 86400, 'label' => 'H-30 (30 hari lagi)', 'urgent' => false, 'legacy_level' => 0],
        'h-20' => ['seconds' => 20 * 86400, 'label' => 'H-20 (20 hari lagi)', 'urgent' => false, 'legacy_level' => 0],
        'h-10' => ['seconds' => 10 * 86400, 'label' => 'H-10 (10 hari lagi)', 'urgent' => false, 'legacy_level' => 0],
        'h-7' => ['seconds' => 7 * 86400, 'label' => 'H-7 (7 hari lagi)', 'urgent' => false, 'legacy_level' => 0],
        'h-5' => ['seconds' => 5 * 86400, 'label' => 'H-5 (5 hari lagi)', 'urgent' => false, 'legacy_level' => 0],
        'h-3' => ['seconds' => 3 * 86400, 'label' => 'H-3 (3 hari lagi)', 'urgent' => false, 'legacy_level' => 1],
        'h-2' => ['seconds' => 2 * 86400, 'label' => 'H-2 (2 hari lagi)', 'urgent' => false, 'legacy_level' => 1],
        'h-1' => ['seconds' => 1 * 86400, 'label' => 'H-1 (1 hari lagi)', 'urgent' => false, 'legacy_level' => 2],
        'j-12' => ['seconds' => 12 * 3600, 'label' => 'J-12 (12 jam lagi)', 'urgent' => false, 'legacy_level' => 2],
        'j-6' => ['seconds' => 6 * 3600, 'label' => 'J-6 (6 jam lagi)', 'urgent' => false, 'legacy_level' => 2],
        'j-4' => ['seconds' => 4 * 3600, 'label' => 'J-4 (4 jam lagi)', 'urgent' => false, 'legacy_level' => 2],
        'j-3' => ['seconds' => 3 * 3600, 'label' => 'J-3 (3 jam lagi)', 'urgent' => true, 'legacy_level' => 3],
        'j-2' => ['seconds' => 2 * 3600, 'label' => 'J-2 (2 jam lagi)', 'urgent' => true, 'legacy_level' => 3],
        'j-1' => ['seconds' => 1 * 3600, 'label' => 'J-1 (1 jam lagi)', 'urgent' => true, 'legacy_level' => 3],
        'm-45' => ['seconds' => 45 * 60, 'label' => 'M-45 (45 menit lagi)', 'urgent' => true, 'legacy_level' => 3],
        'm-30' => ['seconds' => 30 * 60, 'label' => 'M-30 (30 menit lagi)', 'urgent' => true, 'legacy_level' => 3],
        'm-20' => ['seconds' => 20 * 60, 'label' => 'M-20 (20 menit lagi)', 'urgent' => true, 'legacy_level' => 3],
        'm-10' => ['seconds' => 10 * 60, 'label' => 'M-10 (10 menit lagi)', 'urgent' => true, 'legacy_level' => 3],
        'm-5' => ['seconds' => 5 * 60, 'label' => 'M-5 (5 menit lagi)', 'urgent' => true, 'legacy_level' => 3],
        'm-4' => ['seconds' => 4 * 60, 'label' => 'M-4 (4 menit lagi)', 'urgent' => true, 'legacy_level' => 3],
        'm-3' => ['seconds' => 3 * 60, 'label' => 'M-3 (3 menit lagi)', 'urgent' => true, 'legacy_level' => 3],
        'm-2' => ['seconds' => 2 * 60, 'label' => 'M-2 (2 menit lagi)', 'urgent' => true, 'legacy_level' => 3],
        'm-1' => ['seconds' => 1 * 60, 'label' => 'M-1 (1 menit lagi)', 'urgent' => true, 'legacy_level' => 3],
        'd-30' => ['seconds' => 30, 'label' => 'D-30 (30 detik lagi!)', 'urgent' => true, 'legacy_level' => 3],
    ];

    public function __construct(
        protected NotifyService $notify,
    ) {}

    /**
     * Evaluate pending tasks/appointments and send the tightest unnotified countdown stage.
     *
     * @return array{checked: int, notified: int, stages: list<string>, telegram_sent: bool, whatsapp_sent: bool, messages: list<string>}
     */
    public function processDueReminders(?CarbonInterface $now = null): array
    {
        $current = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $horizon = $current->copy()->addDays(30)->addSeconds(5);

        $candidates = Task::query()
            ->pending()
            ->where('deadline', '>', $current)
            ->where('deadline', '<=', $horizon)
            ->orderBy('deadline')
            ->get();

        $dueNormal = [];
        $dueUrgent = [];

        foreach ($candidates as $task) {
            $stageKey = $this->resolveDueStageForTask($task, $current);
            if ($stageKey === null) {
                continue;
            }

            $meta = self::STAGES[$stageKey];
            $entry = [
                'task' => $task,
                'stage' => $stageKey,
                'meta' => $meta,
            ];

            if ($meta['urgent']) {
                $dueUrgent[] = $entry;
            } else {
                $dueNormal[] = $entry;
            }
        }

        if ($dueNormal === [] && $dueUrgent === []) {
            return [
                'checked' => $candidates->count(),
                'notified' => 0,
                'stages' => [],
                'telegram_sent' => false,
                'whatsapp_sent' => false,
                'messages' => [],
            ];
        }

        $telegramSent = false;
        $whatsappSent = false;
        $firedStages = [];
        $summaryMessages = [];

        foreach ([['items' => $dueUrgent, 'level' => 'urgent'], ['items' => $dueNormal, 'level' => 'normal']] as $bucket) {
            if ($bucket['items'] === []) {
                continue;
            }

            $payload = $this->buildStageBatchMessage($bucket['items'], $bucket['level'] === 'urgent');
            $result = $this->notify->send($payload['text'], $bucket['level'], $payload['reply_markup']);

            $telegramSent = $telegramSent || (bool) ($result['telegram']['ok'] ?? false);
            $whatsappSent = $whatsappSent || (bool) ($result['whatsapp']['status'] ?? false);

            // Satu UPDATE per stage (bukan per task) agar jumlah query tetap kecil
            // walau banyak deadline jatuh pada stage yang sama.
            /** @var array<string, list<int>> $idsByStage */
            $idsByStage = [];
            foreach ($bucket['items'] as $item) {
                $idsByStage[$item['stage']][] = (int) $item['task']->id;
            }

            $timestamp = $current->toDateTimeString();

            foreach ($idsByStage as $stageKey => $ids) {
                $legacyLevel = (int) self::STAGES[$stageKey]['legacy_level'];

                Task::query()->whereIn('id', $ids)->update([
                    'reminded_stage' => $stageKey,
                    'reminded_level' => DB::raw(sprintf(
                        'CASE WHEN reminded_level >= %1$d THEN reminded_level ELSE %1$d END',
                        $legacyLevel
                    )),
                    'last_reminded_at' => $timestamp,
                ]);
            }

            foreach ($bucket['items'] as $item) {
                /** @var Task $task */
                $task = $item['task'];
                $stageKey = $item['stage'];
                $meta = $item['meta'];

                // Sinkronkan model di memori tanpa query tambahan.
                $task->forceFill([
                    'reminded_stage' => $stageKey,
                    'reminded_level' => max((int) $task->reminded_level, $meta['legacy_level']),
                    'last_reminded_at' => $current,
                ])->syncOriginal();

                $firedStages[] = $stageKey;
                $summaryMessages[] = strtoupper($stageKey).': '.$task->title;
            }
        }

        return [
            'checked' => $candidates->count(),
            'notified' => count($firedStages),
            'stages' => $firedStages,
            'telegram_sent' => $telegramSent,
            'whatsapp_sent' => $whatsappSent,
            'messages' => $summaryMessages,
        ];
    }

    public function resolveDueStageForTask(Task $task, CarbonInterface $now): ?string
    {
        $secondsLeft = $task->deadline->getTimestamp() - $now->getTimestamp();
        if ($secondsLeft <= 0) {
            return null;
        }

        $stageOrder = array_keys(self::STAGES);
        $currentStageIndex = $task->reminded_stage !== null
            ? array_search($task->reminded_stage, $stageOrder, true)
            : false;

        $matchedIndex = null;
        $matchedKey = null;

        // Walk tightest (d-30) back to furthest (h-30) to pick deepest crossed stage.
        for ($i = count($stageOrder) - 1; $i >= 0; $i--) {
            $key = $stageOrder[$i];
            if ($secondsLeft <= self::STAGES[$key]['seconds']) {
                $matchedIndex = $i;
                $matchedKey = $key;
                break;
            }
        }

        if ($matchedKey === null || $matchedIndex === null) {
            return null;
        }

        if ($currentStageIndex !== false && $matchedIndex <= $currentStageIndex) {
            return null;
        }

        return $matchedKey;
    }

    /**
     * Compute next upcoming checkpoint timestamp & stage for browser live precision scheduling.
     *
     * @return array{next_stage: ?string, trigger_in_seconds: ?int, task_title: ?string}|null
     */
    public function getNextUpcomingCheckpoint(?CarbonInterface $now = null): ?array
    {
        $current = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $tasks = Task::query()
            ->pending()
            ->where('deadline', '>', $current)
            ->where('deadline', '<=', $current->copy()->addDays(30))
            ->orderBy('deadline')
            ->limit(25)
            ->get();

        $bestDelay = null;
        $bestStage = null;
        $bestTitle = null;

        foreach ($tasks as $task) {
            $dueNow = $this->resolveDueStageForTask($task, $current);
            if ($dueNow !== null) {
                return [
                    'next_stage' => $dueNow,
                    'trigger_in_seconds' => 1,
                    'task_title' => $task->title,
                ];
            }

            $secondsLeft = $task->deadline->getTimestamp() - $current->getTimestamp();
            $next = $this->findNextFutureStage($task, $secondsLeft);

            if ($next === null) {
                continue;
            }

            $delay = max(1, $secondsLeft - self::STAGES[$next]['seconds']);

            if ($bestDelay === null || $delay < $bestDelay) {
                $bestDelay = $delay;
                $bestStage = $next;
                $bestTitle = $task->title;
            }
        }

        if ($bestStage === null) {
            return null;
        }

        return [
            'next_stage' => $bestStage,
            'trigger_in_seconds' => $bestDelay,
            'task_title' => $bestTitle,
        ];
    }

    /**
     * @param  list<array{task: Task, stage: string, meta: array{seconds: int, label: string, urgent: bool, legacy_level: int}}>  $items
     * @return array{text: string, reply_markup: ?array<string, mixed>}
     */
    protected function buildStageBatchMessage(array $items, bool $isUrgent): array
    {
        $header = $isUrgent
            ? '🚨 <b>PENGINGAT URGENT JANJI &amp; TUGAS</b>'
            : '🔔 <b>Pengingat Terjadwal Janji &amp; Tugas</b>';

        $lines = [$header, ''];
        $buttons = [];

        foreach ($items as $item) {
            /** @var Task $task */
            $task = $item['task'];
            $stageTag = strtoupper($item['stage']);
            $label = $item['meta']['label'];
            $deadline = $task->deadline->copy()->timezone('Asia/Jakarta');

            $lines[] = sprintf(
                '• <b>[%s]</b> <code>#%d</code> [%s] <b>%s</b> — <code>%s WIB</code> <i>(%s)</i>',
                $stageTag,
                $task->id,
                TelegramService::escape($task->sourceLabel()),
                TelegramService::escape($task->title),
                $deadline->format('d M H:i:s'),
                $label
            );

            if (! empty($task->link)) {
                $lines[] = '  🔗 <a href="'.TelegramService::escape($task->link).'">Buka Tautan</a>';
            }

            $buttons[] = [
                ['text' => "✅ Selesai #{$task->id} ({$stageTag})", 'callback_data' => "done_task:{$task->id}"],
            ];
        }

        return [
            'text' => implode("\n", $lines),
            'reply_markup' => $buttons !== [] ? ['inline_keyboard' => $buttons] : null,
        ];
    }

    /**
     * Helper to label next stage cleanly for Dashboard / UI badges.
     *
     * @return array{last_stage: ?string, due_now: ?string, next_stage: ?string, seconds_left: int}
     */
    public function describeCountdown(Task $task, ?CarbonInterface $now = null): array
    {
        $current = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $secondsLeft = $task->deadline->getTimestamp() - $current->getTimestamp();

        $dueStage = $this->resolveDueStageForTask($task, $current);
        $nextStage = $secondsLeft > 0 ? $this->findNextFutureStage($task, $secondsLeft) : null;

        return [
            'last_stage' => $task->reminded_stage ? strtoupper($task->reminded_stage) : null,
            'due_now' => $dueStage ? strtoupper($dueStage) : null,
            'next_stage' => $nextStage ? strtoupper($nextStage) : null,
            'seconds_left' => $secondsLeft,
        ];
    }

    protected function findNextFutureStage(Task $task, int $secondsLeft): ?string
    {
        if ($secondsLeft <= 0) {
            return null;
        }

        $stageOrder = array_keys(self::STAGES);
        $lastIndex = $task->reminded_stage !== null
            ? array_search($task->reminded_stage, $stageOrder, true)
            : false;

        foreach ($stageOrder as $idx => $key) {
            if ($lastIndex !== false && $idx <= $lastIndex) {
                continue;
            }

            if (self::STAGES[$key]['seconds'] < $secondsLeft) {
                return $key;
            }
        }

        return null;
    }
}
