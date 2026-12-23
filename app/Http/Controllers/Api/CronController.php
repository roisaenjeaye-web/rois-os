<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Services\GoogleClassroomService;
use App\Services\IcsSyncService;
use App\Services\NotifyService;
use App\Services\ReminderStageService;
use App\Services\RoisMessageBuilder;
use App\Services\StudentLifeService;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class CronController extends Controller
{
    public function __construct(
        protected NotifyService $notify,
        protected IcsSyncService $icsSync,
        protected GoogleClassroomService $googleClassroom,
        protected StudentLifeService $studentLife,
        protected RoisMessageBuilder $messages,
        protected ReminderStageService $reminders,
    ) {}

    public function run(Request $request): JsonResponse
    {
        $secret = (string) config('services.rois.cron_secret');
        $providedToken = (string) $request->query('token', '');

        if ($secret === '' || $providedToken === '' || ! hash_equals($secret, $providedToken)) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 403);
        }

        $mode = mb_strtolower(trim((string) $request->query('mode', 'morning')));

        return match ($mode) {
            'morning' => $this->runMorning(),
            'absen' => $this->runAbsenReminder(),
            'noon' => $this->runNoon(),
            'urgent' => $this->runUrgent(),
            'tick', 'reminders' => $this->runTick(),
            'weekly' => $this->runWeekly(),
            'monthly' => $this->runMonthly(),
            default => response()->json(['ok' => false, 'message' => 'Invalid cron mode'], 400),
        };
    }

    protected function runTick(): JsonResponse
    {
        $summary = $this->reminders->processDueReminders();

        return response()->json([
            'ok' => true,
            'mode' => 'tick',
            ...$summary,
        ]);
    }

    protected function runMorning(): JsonResponse
    {
        $syncSummary = null;
        try {
            $syncSummary = $this->icsSync->sync();
        } catch (Throwable $exception) {
            Log::warning('Morning cron ICS sync failed', ['message' => $exception->getMessage()]);
        }

        $gcrSummary = null;
        try {
            $gcrSummary = $this->googleClassroom->sync();
        } catch (Throwable $exception) {
            Log::warning('Morning cron Google Classroom sync failed', ['message' => $exception->getMessage()]);
        }

        $now = now('Asia/Jakarta');
        $briefing = $this->messages->buildMorningBriefing($syncSummary, $now, $gcrSummary);

        if (! empty($briefing['level_2_ids'])) {
            Task::query()
                ->whereIn('id', $briefing['level_2_ids'])
                ->where('reminded_level', '<', 2)
                ->update(['reminded_level' => 2]);
        }

        if (! empty($briefing['level_1_ids'])) {
            Task::query()
                ->whereIn('id', $briefing['level_1_ids'])
                ->where('reminded_level', '<', 1)
                ->update(['reminded_level' => 1]);
        }

        $level = config('services.fonnte.morning_briefing') ? 'urgent' : 'normal';
        $notifyResult = $this->notify->send($briefing['text'], $level, $briefing['reply_markup']);

        return response()->json([
            'ok' => true,
            'mode' => 'morning',
            'ics_sync' => $syncSummary,
            'gcr_sync' => $gcrSummary,
            'tasks_briefed' => count($briefing['upcoming_task_ids']),
            'telegram_sent' => (bool) ($notifyResult['telegram']['ok'] ?? false),
            'whatsapp_sent' => (bool) ($notifyResult['whatsapp']['status'] ?? false),
        ]);
    }

    protected function runUrgent(): JsonResponse
    {
        $cutoff = now('Asia/Jakarta')->addHours(3);

        $urgentTasks = Task::query()
            ->pending()
            ->where('deadline', '<=', $cutoff)
            ->where('reminded_level', '<', 3)
            ->orderBy('deadline')
            ->get();

        if ($urgentTasks->isEmpty()) {
            return response()->json([
                'ok' => true,
                'mode' => 'urgent',
                'notified' => 0,
            ]);
        }

        $payload = $this->messages->buildUrgentTasksMessage($urgentTasks);
        $notifyResult = $this->notify->send($payload['text'], 'urgent', $payload['reply_markup']);

        Task::query()
            ->whereIn('id', $urgentTasks->pluck('id'))
            ->update(['reminded_level' => 3]);

        return response()->json([
            'ok' => true,
            'mode' => 'urgent',
            'notified' => $urgentTasks->count(),
            'telegram_sent' => (bool) ($notifyResult['telegram']['ok'] ?? false),
            'whatsapp_sent' => (bool) ($notifyResult['whatsapp']['status'] ?? false),
        ]);
    }

    protected function runAbsenReminder(): JsonResponse
    {
        $classes = $this->studentLife->findClassesStartingSoon(20);

        if ($classes->isEmpty()) {
            return response()->json([
                'ok' => true,
                'mode' => 'absen',
                'notified' => 0,
            ]);
        }

        $lines = ['⏰ <b>REMINDER ABSEN KULIAH (15 Menit)</b>', ''];
        foreach ($classes as $class) {
            $start = mb_substr((string) $class->start_time, 0, 5);
            $end = mb_substr((string) $class->end_time, 0, 5);
            $room = ! empty($class->room_or_link) ? ' — '.TelegramService::escape($class->room_or_link) : '';
            $lines[] = "• <code>{$start}-{$end}</code> <b>".TelegramService::escape($class->course_name)."</b>{$room}";
        }
        $lines[] = '';
        $lines[] = 'Ketik <code>/absen hadir</code> setelah melakukan presensi.';

        $notifyResult = $this->notify->send(implode("\n", $lines), 'urgent');

        return response()->json([
            'ok' => true,
            'mode' => 'absen',
            'notified' => $classes->count(),
            'telegram_sent' => (bool) ($notifyResult['telegram']['ok'] ?? false),
            'whatsapp_sent' => (bool) ($notifyResult['whatsapp']['status'] ?? false),
        ]);
    }

    protected function runNoon(): JsonResponse
    {
        $notifyResult = $this->notify->send($this->messages->buildNoonRecapMessage(), 'normal');

        return response()->json([
            'ok' => true,
            'mode' => 'noon',
            'telegram_sent' => (bool) ($notifyResult['telegram']['ok'] ?? false),
        ]);
    }

    protected function runWeekly(): JsonResponse
    {
        $notifyResult = $this->notify->send($this->messages->buildWeeklyRecapMessage(), 'normal');

        return response()->json([
            'ok' => true,
            'mode' => 'weekly',
            'telegram_sent' => (bool) ($notifyResult['telegram']['ok'] ?? false),
        ]);
    }

    protected function runMonthly(): JsonResponse
    {
        $notifyResult = $this->notify->send($this->messages->buildMonthlyRecapMessage(), 'normal');

        return response()->json([
            'ok' => true,
            'mode' => 'monthly',
            'telegram_sent' => (bool) ($notifyResult['telegram']['ok'] ?? false),
        ]);
    }
}
