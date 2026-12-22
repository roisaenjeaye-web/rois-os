<?php

namespace App\Console\Commands;

use App\Services\ReminderStageService;
use Illuminate\Console\Command;

class RunRemindersCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'rois:reminders {--watch : Pantau presisi secara kontinu agar pengingat m-5 sampai d-30 tepat detik}';

    /**
     * @var string
     */
    protected $description = 'Jalankan pengecekan pengingat berjenjang H-30 s/d D-30 (tugas, janji, & urgent lainnya)';

    public function handle(ReminderStageService $reminders): int
    {
        if (! $this->option('watch')) {
            $result = $reminders->processDueReminders();
            $this->info(sprintf(
                'Checked: %d | Notified: %d | Stages: %s',
                $result['checked'],
                $result['notified'],
                $result['stages'] !== [] ? implode(', ', $result['stages']) : '-'
            ));

            return self::SUCCESS;
        }

        $this->info('rois-os Precision Reminder Watcher aktif (Ctrl+C untuk berhenti)...');

        while (true) {
            $result = $reminders->processDueReminders();
            if ($result['notified'] > 0) {
                $this->line('['.now('Asia/Jakarta')->format('H:i:s').' WIB] Sent: '.implode('; ', $result['messages']));
            }

            $next = $reminders->getNextUpcomingCheckpoint();
            $sleepSeconds = $next !== null && $next['trigger_in_seconds'] !== null
                ? max(1, min(15, (int) $next['trigger_in_seconds']))
                : 15;

            sleep($sleepSeconds);
        }
    }
}
