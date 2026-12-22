<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BettaSchedule;
use App\Models\BudgetSetting;
use App\Models\Cashflow;
use App\Models\ClassSchedule;
use App\Models\CourseAttendance;
use App\Models\Goal;
use App\Models\KingdomEvent;
use App\Models\LifestyleLog;
use App\Models\Note;
use App\Models\Task;
use App\Models\TradeLog;
use App\Services\BudgetService;
use App\Services\DeepSeekService;
use App\Services\GoogleClassroomService;
use App\Services\IcsSyncService;
use App\Services\NotifyService;
use App\Services\RoisMessageBuilder;
use App\Services\StudentLifeService;
use App\Services\TelegramService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramWebhookController extends Controller
{
    public function __construct(
        protected TelegramService $telegram,
        protected DeepSeekService $deepSeek,
        protected IcsSyncService $icsSync,
        protected GoogleClassroomService $googleClassroom,
        protected BudgetService $budget,
        protected StudentLifeService $studentLife,
        protected NotifyService $notify,
        protected RoisMessageBuilder $messages,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $update = $request->all();
        $ownerChatId = trim((string) config('services.telegram.owner_chat_id'));

        $chatId = $this->extractChatId($update);
        if ($ownerChatId === '' || $chatId === null || (string) $chatId !== $ownerChatId) {
            return response()->json(['ok' => true, 'ignored' => true]);
        }

        if (isset($update['callback_query']) && is_array($update['callback_query'])) {
            $this->handleCallbackQuery($update['callback_query'], $ownerChatId);

            return response()->json(['ok' => true]);
        }

        $text = trim((string) data_get($update, 'message.text', ''));
        if ($text !== '') {
            $this->handleTextMessage($text, $ownerChatId);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * @param  array<string, mixed>  $update
     */
    protected function extractChatId(array $update): ?string
    {
        $chatId = data_get($update, 'message.chat.id')
            ?? data_get($update, 'callback_query.message.chat.id')
            ?? data_get($update, 'callback_query.from.id');

        if ($chatId === null || $chatId === '') {
            return null;
        }

        return (string) $chatId;
    }

    protected function handleTextMessage(string $text, string $chatId): void
    {
        if (! str_starts_with($text, '/')) {
            $this->handleFreeTextAi($text, $chatId);

            return;
        }

        $parts = preg_split('/\s+/', $text, 2) ?: [];
        $rawCommand = mb_strtolower($parts[0] ?? '');
        $command = preg_replace('/@[a-z0-9_]+$/i', '', $rawCommand) ?? $rawCommand;
        $args = trim($parts[1] ?? '');

        match ($command) {
            '/start', '/help' => $this->handleHelp($chatId),
            '/hariini', '/now' => $this->handleHariIni($chatId),
            '/jadwal' => $this->handleJadwal($args, $chatId),
            '/absen' => $this->handleAbsen($args, $chatId),
            '/tugas' => $this->handleTugas($args, $chatId),
            '/janji' => $this->handleTugas($args, $chatId, Task::SOURCE_JANJI),
            '/urgent' => $this->handleTugas($args, $chatId, Task::SOURCE_URGENT),
            '/list' => $this->handleList($chatId),
            '/edit' => $this->handleEdit($args, $chatId),
            '/cupang' => $this->handleCupang($chatId),
            '/catat' => $this->handleCatat($args, $chatId),
            '/setlimit' => $this->handleSetLimit($args, $chatId),
            '/keuangan', '/duit' => $this->handleKeuangan($chatId),
            '/trade' => $this->handleTrade($args, $chatId),
            '/workout' => $this->handleLifestyle(LifestyleLog::CATEGORY_WORKOUT, $args, $chatId),
            '/game' => $this->handleLifestyle(LifestyleLog::CATEGORY_GAMING, $args, $chatId),
            '/kj' => $this->handleKingdomJockey($args, $chatId),
            '/goal' => $this->handleGoal($args, $chatId),
            '/tanya', '/ai' => $this->handleTanyaAi($args, $chatId),
            '/note' => $this->handleNote($args, $chatId),
            '/cari' => $this->handleCari($args, $chatId),
            '/sync' => $this->handleSync($chatId),
            default => $this->telegram->sendMessage(
                $chatId,
                '❓ Perintah tidak dikenali. Ketik /help untuk melihat daftar perintah <b>rois-os</b>.'
            ),
        };
    }

    protected function handleHelp(string $chatId): void
    {
        $helpText = implode("\n", [
            '🤖 <b>rois-os — Personal Automation Hub</b>',
            '',
            '<b>📚 Kuliah, Absensi & Tugas</b>',
            '• /hariini — Ringkasan jadwal, budget, habit & KJ hari ini',
            '• /jadwal [hari] — Jadwal kuliah hari ini / tertentu',
            '• /absen [hadir|izin|sakit|alpa] [matkul] — Catat presensi (target 15 pertemuan)',
            '• /tugas [judul] | [YYYY-MM-DD HH:MM] — Tambah tugas langsung (Rp0)',
            '• /janji [judul] | [YYYY-MM-DD HH:MM] — Tambah janji/pertemuan (pengingat H-30 s/d D-30)',
            '• /urgent [judul] | [YYYY-MM-DD HH:MM] — Tambah agenda urgent lainnya (Rp0)',
            '• /list — Lihat tugas pending + tombol selesai/hapus',
            '• /edit [id] [YYYY-MM-DD HH:MM] — Revisi deadline tugas',
            '• /sync — Sinkronkan kalender ICS & Google Classroom',
            '',
            '<b>🐟 Perawatan Cupang & Habit</b>',
            '• /cupang — Jadwal cupang aktif hari ini + tombol selesai',
            '• /workout [jenis] [menit] [catatan] — Catat sesi workout',
            '• /game [nama_game] [menit] [catatan] — Catat sesi gaming',
            '',
            '<b>👑 Bisnis Kingdom Jockey</b>',
            '• /kj — Rekap order & omzet Kingdom Jockey',
            '• /kj order [nominal] [judul] | /kj selesai [id]',
            '',
            '<b>💰 Keuangan & Trading</b>',
            '• /catat [masuk|keluar] [nominal] [kategori] [catatan]',
            '• /keuangan (atau /duit) — Pengeluaran hari ini & sisa budget',
            '• /setlimit [harian|mingguan|bulanan|besar] [nominal]',
            '• /trade [win|loss|be] [nominal_pnl] [catatan]',
            '',
            '<b>🎯 Goals &amp; AI DeepSeek</b>',
            '• /goal — Lihat progres goals uang (nabung/invest) &amp; goals ilmu',
            '• /goal baru [uang|ilmu] | [judul] | [target] | [satuan]',
            '• /goal + [id] [angka] — Tambah progres goal',
            '• /tanya [pertanyaan] — Tanya DeepSeek AI Coach berdasar data live',
            '',
            '<b>🧠 Second Brain</b>',
            '• /note [isi catatan] — Simpan catatan cepat',
            '• /cari [keyword] — Cari di catatan & tugas',
            '',
            '<i>Tip: Kirim teks bebas tanpa "/" untuk diproses otomatis oleh DeepSeek AI.</i>',
        ]);

        $this->telegram->sendMessage($chatId, $helpText);
    }

    protected function handleJadwal(string $args, string $chatId): void
    {
        $now = now('Asia/Jakarta');
        $requested = $args !== '' ? ClassSchedule::normalizeDay($args) : mb_strtolower($now->englishDayOfWeek);

        if ($requested === null) {
            $this->telegram->sendMessage(
                $chatId,
                '⚠️ Nama hari tidak dikenali. Contoh: <code>/jadwal senin</code> atau <code>/jadwal monday</code>.'
            );

            return;
        }

        $dayLabel = ClassSchedule::DAY_LABELS[$requested] ?? ucfirst($requested);
        $schedules = ClassSchedule::query()
            ->active()
            ->forDay($requested)
            ->orderBy('start_time')
            ->get();

        if ($schedules->isEmpty()) {
            $this->telegram->sendMessage($chatId, "📚 Tidak ada jadwal kuliah aktif pada hari <b>{$dayLabel}</b>.");

            return;
        }

        $lines = ["📚 <b>Jadwal Kuliah — {$dayLabel}</b>", ''];
        foreach ($schedules as $schedule) {
            $start = mb_substr((string) $schedule->start_time, 0, 5);
            $end = mb_substr((string) $schedule->end_time, 0, 5);
            $room = ! empty($schedule->room_or_link)
                ? "\n   📍 ".TelegramService::escape($schedule->room_or_link)
                : '';
            $lines[] = "• <code>{$start} - {$end}</code> <b>".TelegramService::escape($schedule->course_name)."</b>{$room}";
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines));
    }

    protected function handleTugas(string $args, string $chatId, string $defaultSource = Task::SOURCE_PRIBADI): void
    {
        if (! str_contains($args, '|')) {
            $cmdLabel = match ($defaultSource) {
                Task::SOURCE_JANJI => '/janji',
                Task::SOURCE_URGENT => '/urgent',
                default => '/tugas',
            };
            $this->telegram->sendMessage(
                $chatId,
                "⚠️ Format salah.\nGunakan: <code>{$cmdLabel} [judul] | [YYYY-MM-DD HH:MM]</code>\nContoh: <code>{$cmdLabel} Meet Client | 2026-12-25 19:00</code>"
            );

            return;
        }

        $segments = array_map('trim', explode('|', $args, 3));
        $title = $segments[0] ?? '';
        $deadlineRaw = $segments[1] ?? '';
        $sourceRaw = mb_strtolower($segments[2] ?? $defaultSource);
        $source = in_array($sourceRaw, array_keys(Task::SOURCES), true)
            ? $sourceRaw
            : $defaultSource;

        if ($title === '' || $deadlineRaw === '') {
            $this->telegram->sendMessage($chatId, '⚠️ Judul dan deadline tidak boleh kosong.');

            return;
        }

        $deadline = $this->parseDateTime($deadlineRaw);
        if ($deadline === null) {
            $this->telegram->sendMessage(
                $chatId,
                '⚠️ Format tanggal salah. Gunakan <code>YYYY-MM-DD HH:MM</code> (contoh: <code>2026-12-25 23:59</code>).'
            );

            return;
        }

        $task = Task::query()->create([
            'title' => mb_substr($title, 0, 255),
            'source' => $source,
            'deadline' => $deadline,
            'status' => Task::STATUS_PENDING,
            'reminded_level' => 0,
        ]);

        $this->telegram->sendMessage(
            $chatId,
            sprintf(
                "✅ Tugas tersimpan (<b>#%d</b>)\n📌 %s\n🏷️ Sumber: %s\n⏰ Deadline: <code>%s WIB</code>",
                $task->id,
                TelegramService::escape($task->title),
                $task->source,
                $deadline->format('Y-m-d H:i')
            )
        );
    }

    protected function handleList(string $chatId): void
    {
        $payload = $this->messages->buildPendingTasksMessage();
        $this->telegram->sendMessage($chatId, $payload['text'], $payload['reply_markup']);
    }

    protected function handleEdit(string $args, string $chatId): void
    {
        if (preg_match('/^#?(\d+)\s+(.+)$/', $args, $matches) !== 1) {
            $this->telegram->sendMessage(
                $chatId,
                "⚠️ Format salah.\nGunakan: <code>/edit [id] [YYYY-MM-DD HH:MM]</code>"
            );

            return;
        }

        $task = Task::query()->find((int) $matches[1]);
        if ($task === null) {
            $this->telegram->sendMessage($chatId, "❌ Tugas #{$matches[1]} tidak ditemukan.");

            return;
        }

        $newDeadline = $this->parseDateTime(trim($matches[2]));
        if ($newDeadline === null) {
            $this->telegram->sendMessage(
                $chatId,
                '⚠️ Format tanggal tidak valid. Gunakan <code>YYYY-MM-DD HH:MM</code>.'
            );

            return;
        }

        $task->deadline = $newDeadline;
        $task->reminded_stage = null;
        if ($newDeadline->greaterThan(now('Asia/Jakarta')->addHours(3))) {
            $task->reminded_level = 0;
        }
        $task->save();

        $this->telegram->sendMessage(
            $chatId,
            sprintf(
                '✏️ Deadline tugas <b>#%d</b> (%s) diubah ke <code>%s WIB</code>.',
                $task->id,
                TelegramService::escape($task->title),
                $newDeadline->format('Y-m-d H:i')
            )
        );
    }

    protected function handleCupang(string $chatId): void
    {
        $payload = $this->messages->buildBettaTodayMessage();
        $this->telegram->sendMessage($chatId, $payload['text'], $payload['reply_markup']);
    }

    protected function handleCatat(string $args, string $chatId): void
    {
        $tokens = preg_split('/\s+/', $args, 4) ?: [];
        if (count($tokens) < 3) {
            $this->telegram->sendMessage(
                $chatId,
                "⚠️ Format salah.\nGunakan: <code>/catat [masuk|keluar] [nominal] [kategori] [catatan opsional]</code>\nContoh: <code>/catat keluar 25000 Makan Nasi Padang</code>"
            );

            return;
        }

        $direction = mb_strtolower($tokens[0]);
        $type = match ($direction) {
            'masuk', 'income' => Cashflow::TYPE_INCOME,
            'keluar', 'expense' => Cashflow::TYPE_EXPENSE,
            default => null,
        };

        if ($type === null) {
            $this->telegram->sendMessage($chatId, '⚠️ Tipe harus <code>masuk</code> atau <code>keluar</code>.');

            return;
        }

        $amount = $this->parseAmount($tokens[1]);
        if ($amount <= 0) {
            $this->telegram->sendMessage($chatId, '⚠️ Nominal harus angka lebih dari 0.');

            return;
        }

        $category = mb_substr(trim($tokens[2]), 0, 100);
        $notes = isset($tokens[3]) && trim($tokens[3]) !== '' ? trim($tokens[3]) : null;

        $cashflow = Cashflow::query()->create([
            'type' => $type,
            'category' => $category,
            'amount' => $amount,
            'notes' => $notes,
            'logged_at' => now('Asia/Jakarta'),
        ]);

        $emoji = $type === Cashflow::TYPE_INCOME ? '💚' : '💸';
        $label = $type === Cashflow::TYPE_INCOME ? 'Pemasukan' : 'Pengeluaran';

        $message = sprintf(
            "%s <b>%s tercatat (#%d)</b>\n• Nominal: <b>Rp %s</b>\n• Kategori: %s",
            $emoji,
            $label,
            $cashflow->id,
            number_format($amount, 0, ',', '.'),
            TelegramService::escape($category)
        );
        if ($notes !== null) {
            $message .= "\n• Catatan: ".TelegramService::escape($notes);
        }

        $this->sendCashflowConfirmation($cashflow, $message);
    }

    protected function sendCashflowConfirmation(Cashflow $cashflow, string $message): void
    {
        $level = 'normal';

        if ($cashflow->type === Cashflow::TYPE_EXPENSE) {
            $alerts = $this->budget->buildInstantExpenseAlerts($cashflow);
            if ($alerts !== []) {
                $message .= "\n\n".implode("\n", $alerts);
            }
            $level = $this->budget->determineNotificationLevel($cashflow);
        }

        $this->notify->send($message, $level);
    }

    protected function handleSetLimit(string $args, string $chatId): void
    {
        $tokens = preg_split('/\s+/', $args, 2) ?: [];
        if (count($tokens) < 2) {
            $this->telegram->sendMessage(
                $chatId,
                "⚠️ Format salah.\nGunakan: <code>/setlimit [harian|mingguan|bulanan|besar] [nominal]</code>\nContoh: <code>/setlimit harian 50000</code>"
            );

            return;
        }

        $scope = mb_strtolower($tokens[0]);
        $columnMap = [
            'harian' => ['column' => 'daily_limit', 'label' => 'Limit Harian'],
            'daily' => ['column' => 'daily_limit', 'label' => 'Limit Harian'],
            'mingguan' => ['column' => 'weekly_limit', 'label' => 'Limit Mingguan'],
            'weekly' => ['column' => 'weekly_limit', 'label' => 'Limit Mingguan'],
            'bulanan' => ['column' => 'monthly_limit', 'label' => 'Limit Bulanan'],
            'monthly' => ['column' => 'monthly_limit', 'label' => 'Limit Bulanan'],
            'besar' => ['column' => 'big_expense_threshold', 'label' => 'Batas Pengeluaran Besar'],
            'threshold' => ['column' => 'big_expense_threshold', 'label' => 'Batas Pengeluaran Besar'],
            'big' => ['column' => 'big_expense_threshold', 'label' => 'Batas Pengeluaran Besar'],
        ];

        if (! isset($columnMap[$scope])) {
            $this->telegram->sendMessage(
                $chatId,
                '⚠️ Jenis limit tidak dikenali. Pilih: <code>harian</code>, <code>mingguan</code>, <code>bulanan</code>, atau <code>besar</code>.'
            );

            return;
        }

        $amount = $this->parseAmount($tokens[1]);
        if ($amount <= 0) {
            $this->telegram->sendMessage($chatId, '⚠️ Nominal limit harus lebih dari 0.');

            return;
        }

        $setting = BudgetSetting::current();
        $setting->update([$columnMap[$scope]['column'] => $amount]);

        $this->telegram->sendMessage(
            $chatId,
            sprintf(
                "✅ <b>%s diperbarui ke Rp %s</b>\n\n• Harian: Rp %s\n• Mingguan: Rp %s\n• Bulanan: Rp %s\n• Batas Besar: Rp %s",
                $columnMap[$scope]['label'],
                number_format($amount, 0, ',', '.'),
                number_format($setting->daily_limit, 0, ',', '.'),
                number_format($setting->weekly_limit, 0, ',', '.'),
                number_format($setting->monthly_limit, 0, ',', '.'),
                number_format($setting->big_expense_threshold, 0, ',', '.')
            )
        );
    }

    protected function handleKeuangan(string $chatId): void
    {
        $this->telegram->sendMessage($chatId, $this->messages->buildKeuanganSummaryMessage());
    }

    protected function handleHariIni(string $chatId): void
    {
        $this->telegram->sendMessage($chatId, $this->messages->buildTodayOverviewMessage());
    }

    protected function handleAbsen(string $args, string $chatId): void
    {
        if ($args === '') {
            $summaries = $this->studentLife->getCourseAttendanceSummary();
            if ($summaries === []) {
                $this->telegram->sendMessage(
                    $chatId,
                    "🎓 <b>Rekap Absensi Kuliah (Target 15 Pertemuan)</b>\nBelum ada jadwal kuliah atau presensi.\nGunakan: <code>/absen hadir [nama_matkul]</code>"
                );

                return;
            }

            $lines = ['🎓 <b>Rekap Absensi Kuliah (Target 15 Pertemuan)</b>', ''];
            foreach ($summaries as $course) {
                $icon = $course['is_warning'] ? '⚠️' : '✅';
                $lines[] = sprintf(
                    '%s <b>%s</b>: %d/%d hadir (%.1f%% | Sisa %d pertemuan)',
                    $icon,
                    TelegramService::escape($course['course_name']),
                    $course['hadir'],
                    $course['target_meetings'],
                    $course['attendance_pct'],
                    $course['remaining_meetings']
                );
            }

            $this->telegram->sendMessage($chatId, implode("\n", $lines));

            return;
        }

        $tokens = preg_split('/\s+/', $args, 2) ?: [];
        $status = mb_strtolower($tokens[0] ?? '');
        $courseQuery = trim($tokens[1] ?? '');

        if (! array_key_exists($status, CourseAttendance::STATUSES)) {
            $this->telegram->sendMessage(
                $chatId,
                "⚠️ Status absen tidak valid.\nGunakan: <code>/absen [hadir|izin|sakit|alpa] [nama_matkul]</code>"
            );

            return;
        }

        $schedule = $this->studentLife->findScheduleForAttendance($courseQuery);
        $courseName = $schedule?->course_name ?? $courseQuery;

        if ($courseName === '') {
            $this->telegram->sendMessage(
                $chatId,
                '⚠️ Tidak ada jadwal kuliah hari ini. Sebutkan nama mata kuliah: <code>/absen hadir Algoritma</code>'
            );

            return;
        }

        $attendance = $this->studentLife->recordAttendance($schedule, $courseName, $status);
        $stats = $this->studentLife->getCourseStats($attendance->course_name, $attendance->class_schedule_id);

        $warningLine = $stats['is_warning']
            ? "\n⚠️ <b>Perhatian:</b> Kehadiran di bawah 75%!"
            : '';

        $this->telegram->sendMessage(
            $chatId,
            sprintf(
                "🎓 <b>Absensi Tercatat (#%d)</b>\n• Matkul: <b>%s</b>\n• Pertemuan ke: <b>%d / %d</b>\n• Status: <b>%s</b>\n• Kehadiran: <b>%.1f%%</b> (%d hadir, %d alpa)%s",
                $attendance->id,
                TelegramService::escape($attendance->course_name),
                $attendance->meeting_number,
                $stats['target_meetings'],
                strtoupper($status),
                $stats['attendance_pct'],
                $stats['hadir'],
                $stats['alpa'],
                $warningLine
            )
        );
    }

    protected function handleLifestyle(string $category, string $args, string $chatId): void
    {
        $isWorkout = $category === LifestyleLog::CATEGORY_WORKOUT;
        $label = $isWorkout ? 'Workout' : 'Gaming';
        $emoji = $isWorkout ? '🏋️' : '🎮';

        if ($args === '') {
            $usage = $isWorkout ? '/workout [jenis] [menit] [catatan]' : '/game [nama_game] [menit] [catatan]';
            $this->telegram->sendMessage($chatId, "⚠️ Gunakan: <code>{$usage}</code>");

            return;
        }

        $tokens = preg_split('/\s+/', $args, 3) ?: [];
        $activity = mb_substr(trim($tokens[0]), 0, 255);
        $defaultMinutes = $isWorkout ? 30 : 60;
        $duration = $defaultMinutes;
        $notes = null;

        if (isset($tokens[1]) && is_numeric($tokens[1])) {
            $duration = max(1, (int) $tokens[1]);
            $notes = isset($tokens[2]) && trim($tokens[2]) !== '' ? trim($tokens[2]) : null;
        } elseif (isset($tokens[1])) {
            $notes = trim($tokens[1].(isset($tokens[2]) ? ' '.$tokens[2] : ''));
        }

        $log = LifestyleLog::query()->create([
            'category' => $category,
            'activity' => $activity,
            'duration_minutes' => $duration,
            'notes' => $notes,
            'logged_at' => now('Asia/Jakarta'),
        ]);

        $summary = $this->studentLife->getLifestyleSummary();
        $weekStats = $summary['week'];

        $extraLine = '';
        if ($isWorkout) {
            $extraLine = "\n• Minggu ini: <b>{$weekStats['workout_sessions']}x workout</b> ({$weekStats['workout_minutes']} menit)";
        } else {
            $extraLine = "\n• Minggu ini: <b>{$weekStats['gaming_sessions']}x gaming</b> ({$weekStats['gaming_minutes']} menit)";
            $dueTodayCount = Task::query()->pending()->where('deadline', '<=', now('Asia/Jakarta')->endOfDay())->count();
            if ($dueTodayCount > 0) {
                $extraLine .= "\n⏳ <i>Reminder: ada {$dueTodayCount} tugas deadline hari ini/terlewat.</i>";
            }
        }

        $this->telegram->sendMessage(
            $chatId,
            sprintf(
                "%s <b>%s tercatat (#%d)</b>\n• Aktivitas: <b>%s</b>\n• Durasi: <b>%d menit</b>%s",
                $emoji,
                $label,
                $log->id,
                TelegramService::escape($activity),
                $duration,
                $extraLine
            )
        );
    }

    protected function handleKingdomJockey(string $args, string $chatId): void
    {
        if ($args === '' || mb_strtolower($args) === 'rekap') {
            $summary = $this->studentLife->getKingdomSummary();
            $openOrders = KingdomEvent::query()
                ->whereIn('status', [KingdomEvent::STATUS_OPEN, KingdomEvent::STATUS_IN_PROGRESS])
                ->latest('occurred_at')
                ->limit(5)
                ->get();

            $lines = [
                '👑 <b>Kingdom Jockey Command Center</b>',
                '• Order Aktif: <b>'.$summary['open_count'].'</b>',
                '• Omzet Minggu Ini: <b>Rp '.number_format($summary['week_amount'], 0, ',', '.').'</b>',
                '• Omzet Bulan Ini: <b>Rp '.number_format($summary['month_amount'], 0, ',', '.').'</b>',
            ];

            $adminUrl = trim((string) config('services.kingdom_jockey.admin_url'))
                ?: trim((string) config('services.kingdom_jockey.url'));
            if ($adminUrl !== '') {
                $lines[] = '• Portal Web: '.TelegramService::escape($adminUrl);
            }

            if ($openOrders->isNotEmpty()) {
                $lines[] = '';
                $lines[] = '<b>Order Aktif Terbaru:</b>';
                foreach ($openOrders as $order) {
                    $lines[] = sprintf(
                        '• <b>#%d</b> %s — Rp %s (%s)',
                        $order->id,
                        TelegramService::escape($order->title),
                        number_format($order->amount, 0, ',', '.'),
                        $order->status
                    );
                }
            }

            $this->telegram->sendMessage($chatId, implode("\n", $lines));

            return;
        }

        $tokens = preg_split('/\s+/', $args, 3) ?: [];
        $sub = mb_strtolower($tokens[0] ?? '');

        if ($sub === 'selesai' && isset($tokens[1]) && is_numeric($tokens[1])) {
            $event = KingdomEvent::query()->find((int) $tokens[1]);
            if ($event === null) {
                $this->telegram->sendMessage($chatId, "❌ Order Kingdom Jockey #{$tokens[1]} tidak ditemukan.");

                return;
            }

            $event->update(['status' => KingdomEvent::STATUS_DONE]);
            $this->telegram->sendMessage(
                $chatId,
                '✅ Order Kingdom Jockey <b>#'.$event->id.'</b> ('.TelegramService::escape($event->title).') selesai.'
            );

            return;
        }

        if ($sub === 'order' && count($tokens) >= 3) {
            $amount = $this->parseAmount($tokens[1]);
            $title = mb_substr(trim($tokens[2]), 0, 255);

            if ($amount <= 0 || $title === '') {
                $this->telegram->sendMessage($chatId, '⚠️ Gunakan: <code>/kj order [nominal] [judul order]</code>');

                return;
            }

            $event = KingdomEvent::query()->create([
                'event_type' => 'manual',
                'title' => $title,
                'amount' => $amount,
                'status' => KingdomEvent::STATUS_OPEN,
                'occurred_at' => now('Asia/Jakarta'),
            ]);

            $this->telegram->sendMessage(
                $chatId,
                sprintf(
                    "👑 <b>Order Kingdom Jockey dicatat (#%d)</b>\n• %s — <b>Rp %s</b>",
                    $event->id,
                    TelegramService::escape($event->title),
                    number_format($event->amount, 0, ',', '.')
                )
            );

            return;
        }

        $this->telegram->sendMessage(
            $chatId,
            '⚠️ Format: <code>/kj</code>, <code>/kj order [nominal] [judul]</code>, atau <code>/kj selesai [id]</code>'
        );
    }

    protected function handleGoal(string $args, string $chatId): void
    {
        if ($args === '') {
            $goals = Goal::query()->orderBy('status')->orderBy('category')->orderBy('id')->get();
            if ($goals->isEmpty()) {
                $this->telegram->sendMessage(
                    $chatId,
                    "🎯 <b>Goals Uang &amp; Ilmu</b>\nBelum ada goal tercatat.\nContoh:\n<code>/goal baru uang | Dana Darurat | 10jt | Rp</code>\n<code>/goal baru ilmu | Kuasai System Design | 20 | jam</code>"
                );

                return;
            }

            $lines = ['🎯 <b>Goals Uang &amp; Ilmu</b>', ''];
            foreach ($goals as $goal) {
                $icon = $goal->status === Goal::STATUS_COMPLETED ? '🏆' : ($goal->category === Goal::CATEGORY_FINANCE ? '💰' : '📚');
                $lines[] = sprintf(
                    "%s <b>#%d</b> %s\n   <code>%s</code> <b>%.1f%%</b> (%s / %s)",
                    $icon,
                    $goal->id,
                    TelegramService::escape($goal->title),
                    $goal->renderBar(),
                    $goal->progressPercentage(),
                    $goal->formatValue($goal->current_value),
                    $goal->formatValue($goal->target_value)
                );
            }

            $this->telegram->sendMessage($chatId, implode("\n", $lines));

            return;
        }

        if (preg_match('/^(?:\+|tambah)\s+#?(\d+)\s+(.+)$/i', $args, $matches) === 1) {
            $goal = Goal::query()->find((int) $matches[1]);
            if ($goal === null) {
                $this->telegram->sendMessage($chatId, "❌ Goal #{$matches[1]} tidak ditemukan.");

                return;
            }

            $delta = $this->parseAmount($matches[2]);
            if ($delta <= 0) {
                $this->telegram->sendMessage($chatId, '⚠️ Nominal/angka progres harus lebih dari 0.');

                return;
            }

            $goal->addProgress($delta);
            $doneBadge = $goal->status === Goal::STATUS_COMPLETED ? "\n🏆 <b>SELAMAT! Goal ini telah tercapai!</b>" : '';

            $this->telegram->sendMessage(
                $chatId,
                sprintf(
                    "🎯 <b>Progres Goal #%d diperbarui</b>\n• %s\n• <code>%s</code> <b>%.1f%%</b> (%s / %s)%s",
                    $goal->id,
                    TelegramService::escape($goal->title),
                    $goal->renderBar(),
                    $goal->progressPercentage(),
                    $goal->formatValue($goal->current_value),
                    $goal->formatValue($goal->target_value),
                    $doneBadge
                )
            );

            return;
        }

        if (preg_match('/^baru\s+(.+)$/i', $args, $matches) === 1) {
            $segments = array_map('trim', explode('|', $matches[1], 4));
            if (count($segments) < 3) {
                $this->telegram->sendMessage(
                    $chatId,
                    "⚠️ Format salah.\nGunakan: <code>/goal baru [uang|ilmu] | [judul] | [target] | [satuan_opsional]</code>"
                );

                return;
            }

            $rawCategory = mb_strtolower($segments[0]);
            $category = match ($rawCategory) {
                'uang', 'nabung', 'invest', 'finance' => Goal::CATEGORY_FINANCE,
                'ilmu', 'skill', 'belajar', 'knowledge' => Goal::CATEGORY_KNOWLEDGE,
                default => null,
            };

            if ($category === null) {
                $this->telegram->sendMessage($chatId, '⚠️ Kategori goal harus <code>uang</code> atau <code>ilmu</code>.');

                return;
            }

            $title = mb_substr($segments[1], 0, 255);
            $target = $this->parseAmount($segments[2]);
            $unit = mb_substr($segments[3] ?? ($category === Goal::CATEGORY_FINANCE ? 'Rp' : 'jam'), 0, 24) ?: 'Rp';

            if ($title === '' || $target <= 0) {
                $this->telegram->sendMessage($chatId, '⚠️ Judul dan target angka harus valid.');

                return;
            }

            $goal = Goal::query()->create([
                'category' => $category,
                'title' => $title,
                'target_value' => $target,
                'current_value' => 0,
                'unit' => $unit,
                'status' => Goal::STATUS_ACTIVE,
            ]);

            $this->telegram->sendMessage(
                $chatId,
                sprintf(
                    "🎯 <b>Goal Baru Dibuat (#%d)</b>\n• Kategori: %s\n• %s — Target: <b>%s</b>",
                    $goal->id,
                    $category === Goal::CATEGORY_FINANCE ? 'Uang / Invest' : 'Ilmu / Skill',
                    TelegramService::escape($goal->title),
                    $goal->formatValue($goal->target_value)
                )
            );

            return;
        }

        $this->telegram->sendMessage(
            $chatId,
            '⚠️ Format: <code>/goal</code>, <code>/goal baru [uang|ilmu] | [judul] | [target] | [satuan]</code>, atau <code>/goal + [id] [angka]</code>'
        );
    }

    protected function handleTanyaAi(string $args, string $chatId): void
    {
        if ($args === '') {
            $this->telegram->sendMessage(
                $chatId,
                '⚠️ Gunakan: <code>/tanya [pertanyaan]</code> (contoh: <code>/tanya evaluasi keuangan dan goals minggu ini</code>).'
            );

            return;
        }

        try {
            $context = $this->studentLife->buildAiContextSnapshot($this->budget);
            $answer = $this->deepSeek->askCoach($args, $context);
            $this->telegram->sendMessage($chatId, "🤖✨ <b>DeepSeek AI Coach</b>\n\n".TelegramService::escape($answer));
        } catch (Throwable $exception) {
            Log::warning('DeepSeek coach failed', ['message' => $exception->getMessage()]);
            $this->telegram->sendMessage(
                $chatId,
                '❌ AI Coach gagal merespons: '.TelegramService::escape($exception->getMessage())
            );
        }
    }

    protected function handleTrade(string $args, string $chatId): void
    {
        $tokens = preg_split('/\s+/', $args, 3) ?: [];
        if (count($tokens) < 2) {
            $this->telegram->sendMessage(
                $chatId,
                "⚠️ Format salah.\nGunakan: <code>/trade [win|loss|be] [nominal_pnl] [catatan opsional]</code>\nContoh: <code>/trade win 45.50 London breakout</code>"
            );

            return;
        }

        $result = mb_strtolower($tokens[0]);
        if (! in_array($result, [TradeLog::RESULT_WIN, TradeLog::RESULT_LOSS, TradeLog::RESULT_BE], true)) {
            $this->telegram->sendMessage($chatId, '⚠️ Hasil trade harus <code>win</code>, <code>loss</code>, atau <code>be</code>.');

            return;
        }

        $rawPnl = str_replace([',', '$', 'USD', '+'], ['.', '', '', ''], trim($tokens[1]));
        if (! is_numeric($rawPnl)) {
            $this->telegram->sendMessage($chatId, '⚠️ Nominal PnL harus berupa angka (contoh: <code>45.50</code> atau <code>-20</code>).');

            return;
        }

        $numericPnl = (float) $rawPnl;
        if ($result === TradeLog::RESULT_LOSS) {
            $numericPnl = -1 * abs($numericPnl);
        } elseif ($result === TradeLog::RESULT_WIN) {
            $numericPnl = abs($numericPnl);
        }

        $notes = isset($tokens[2]) && trim($tokens[2]) !== '' ? trim($tokens[2]) : null;

        $trade = TradeLog::query()->create([
            'pair' => 'XAUUSD',
            'result' => $result,
            'pnl_amount' => round($numericPnl, 2),
            'notes' => $notes,
            'traded_at' => now('Asia/Jakarta'),
        ]);

        $emoji = match ($result) {
            TradeLog::RESULT_WIN => '🟢',
            TradeLog::RESULT_LOSS => '🔴',
            default => '⚪',
        };
        $sign = $numericPnl >= 0 ? '+' : '';

        $message = sprintf(
            "%s <b>Trade XAUUSD dicatat (#%d)</b>\n• Result: <b>%s</b>\n• PnL: <b>%s%s</b>",
            $emoji,
            $trade->id,
            strtoupper($result),
            $sign,
            number_format($numericPnl, 2, '.', ',')
        );
        if ($notes !== null) {
            $message .= "\n• Catatan: ".TelegramService::escape($notes);
        }

        $this->telegram->sendMessage($chatId, $message);
    }

    protected function handleNote(string $args, string $chatId): void
    {
        if ($args === '') {
            $this->telegram->sendMessage(
                $chatId,
                '⚠️ Gunakan: <code>/note [isi catatan]</code> (opsional: <code>Judul | Isi #tag</code>).'
            );

            return;
        }

        $title = null;
        $content = $args;

        if (str_contains($args, '|')) {
            [$rawTitle, $rawContent] = array_map('trim', explode('|', $args, 2));
            if ($rawTitle !== '' && $rawContent !== '') {
                $title = mb_substr($rawTitle, 0, 255);
                $content = $rawContent;
            }
        }

        $tags = null;
        if (preg_match_all('/#([a-zA-Z0-9_-]+)/', $content, $matches) > 0) {
            $tags = implode(',', array_unique(array_map('mb_strtolower', $matches[1])));
        }

        $note = Note::query()->create([
            'title' => $title,
            'content' => $content,
            'tags' => $tags,
        ]);

        $preview = mb_substr($content, 0, 140).(mb_strlen($content) > 140 ? '...' : '');
        $titleLine = $title !== null ? "\n📌 <b>".TelegramService::escape($title).'</b>' : '';
        $tagsLine = $tags !== null ? "\n🏷️ <code>".TelegramService::escape($tags).'</code>' : '';

        $this->telegram->sendMessage(
            $chatId,
            "🧠 <b>Catatan tersimpan (#{$note->id})</b>{$titleLine}\n".TelegramService::escape($preview).$tagsLine
        );
    }

    protected function handleCari(string $args, string $chatId): void
    {
        if ($args === '') {
            $this->telegram->sendMessage($chatId, '⚠️ Gunakan: <code>/cari [keyword]</code>');

            return;
        }

        $keyword = '%'.$args.'%';

        $tasks = Task::query()
            ->where(function ($query) use ($keyword): void {
                $query->where('title', 'like', $keyword)
                    ->orWhere('source', 'like', $keyword);
            })
            ->orderByDesc('deadline')
            ->limit(5)
            ->get();

        $notes = Note::query()
            ->where(function ($query) use ($keyword): void {
                $query->where('title', 'like', $keyword)
                    ->orWhere('content', 'like', $keyword)
                    ->orWhere('tags', 'like', $keyword);
            })
            ->latest()
            ->limit(5)
            ->get();

        if ($tasks->isEmpty() && $notes->isEmpty()) {
            $this->telegram->sendMessage(
                $chatId,
                '🔍 Tidak ditemukan hasil untuk <code>'.TelegramService::escape($args).'</code>.'
            );

            return;
        }

        $lines = ['🔍 <b>Hasil Pencarian:</b> <code>'.TelegramService::escape($args).'</code>'];

        if ($tasks->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '<b>Tugas:</b>';
            foreach ($tasks as $task) {
                $statusIcon = $task->status === Task::STATUS_DONE ? '✅' : '⏳';
                $lines[] = sprintf(
                    '%s <b>#%d</b> %s (<code>%s</code>)',
                    $statusIcon,
                    $task->id,
                    TelegramService::escape($task->title),
                    $task->deadline->timezone('Asia/Jakarta')->format('d M H:i')
                );
            }
        }

        if ($notes->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '<b>Catatan:</b>';
            foreach ($notes as $note) {
                $label = $note->title ? TelegramService::escape($note->title).': ' : '';
                $snippet = mb_substr($note->content, 0, 80);
                $lines[] = "📝 <b>#{$note->id}</b> {$label}".TelegramService::escape($snippet);
            }
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines));
    }

    protected function handleSync(string $chatId): void
    {
        $lines = [];
        $anyConfigured = false;

        try {
            $icsResult = $this->icsSync->sync();
            if ($icsResult['configured']) {
                $anyConfigured = true;
                $lines[] = sprintf(
                    "🔄 <b>Sync Kalender ICS</b>\n• Tugas baru: <b>%d</b> | Diperbarui: <b>%d</b> | Total event: %d",
                    $icsResult['created'],
                    $icsResult['updated'],
                    $icsResult['total_events']
                );
            }
        } catch (Throwable $exception) {
            $anyConfigured = true;
            Log::warning('Manual ICS sync failed', ['message' => $exception->getMessage()]);
            $lines[] = '❌ Gagal sinkronisasi ICS: '.TelegramService::escape($exception->getMessage());
        }

        try {
            $gcrResult = $this->googleClassroom->sync();
            if ($gcrResult['configured']) {
                $anyConfigured = true;
                $lines[] = sprintf(
                    "🎓 <b>Sync Google Classroom</b>\n• Course aktif: %d | Tugas baru: <b>%d</b> | Diperbarui: <b>%d</b>",
                    $gcrResult['courses'],
                    $gcrResult['created'],
                    $gcrResult['updated']
                );
            }
        } catch (Throwable $exception) {
            $anyConfigured = true;
            Log::warning('Manual Google Classroom sync failed', ['message' => $exception->getMessage()]);
            $lines[] = '❌ Gagal sinkronisasi Google Classroom: '.TelegramService::escape($exception->getMessage());
        }

        if (! $anyConfigured) {
            $this->telegram->sendMessage(
                $chatId,
                'ℹ️ Belum ada integrasi sync yang dikonfigurasi (<code>CAMPUS_ICS_URL</code> atau kredensial <code>GOOGLE_*</code>).'
            );

            return;
        }

        $this->telegram->sendMessage($chatId, implode("\n\n", $lines));
    }

    protected function handleFreeTextAi(string $text, string $chatId): void
    {
        try {
            $parsed = $this->deepSeek->parseFreeText($text);
        } catch (Throwable $exception) {
            Log::warning('DeepSeek fallback failed', ['message' => $exception->getMessage()]);
            $this->telegram->sendMessage(
                $chatId,
                '⚠️ AI fallback gagal memproses pesan: '.TelegramService::escape($exception->getMessage())
                ."\nGunakan perintah /tugas, /catat, atau /note untuk input langsung."
            );

            return;
        }

        if ($parsed['type'] === 'task') {
            $deadline = Carbon::parse($parsed['deadline'], 'Asia/Jakarta');
            $task = Task::query()->create([
                'title' => mb_substr((string) $parsed['title'], 0, 255),
                'source' => $parsed['source'],
                'deadline' => $deadline,
                'status' => Task::STATUS_PENDING,
                'link' => $parsed['link'],
                'reminded_level' => 0,
            ]);

            $this->telegram->sendMessage(
                $chatId,
                sprintf(
                    "🤖✅ <b>AI → Tugas (#%d)</b>\n📌 %s\n🏷️ %s | ⏰ <code>%s WIB</code>",
                    $task->id,
                    TelegramService::escape($task->title),
                    $task->source,
                    $deadline->format('Y-m-d H:i')
                )
            );

            return;
        }

        if ($parsed['type'] === 'cashflow') {
            $cashflow = Cashflow::query()->create([
                'type' => $parsed['cashflow_type'],
                'category' => mb_substr((string) $parsed['category'], 0, 100),
                'amount' => (int) $parsed['amount'],
                'notes' => $parsed['notes'],
                'logged_at' => now('Asia/Jakarta'),
            ]);

            $label = $cashflow->type === Cashflow::TYPE_INCOME ? 'Pemasukan' : 'Pengeluaran';
            $message = sprintf(
                "🤖💰 <b>AI → Cashflow (#%d)</b>\n• %s: <b>Rp %s</b>\n• Kategori: %s",
                $cashflow->id,
                $label,
                number_format($cashflow->amount, 0, ',', '.'),
                TelegramService::escape($cashflow->category)
            );

            $this->sendCashflowConfirmation($cashflow, $message);

            return;
        }

        if ($parsed['type'] === 'goal_progress') {
            $goal = $this->studentLife->applyGoalProgress(
                $parsed['goal_category'],
                $parsed['goal_title'],
                (int) $parsed['delta'],
                (int) $parsed['target_value'],
                $parsed['unit'],
                $parsed['notes'],
            );

            $this->telegram->sendMessage(
                $chatId,
                sprintf(
                    "🤖🎯 <b>AI → Goal (#%d)</b>\n• %s\n• <code>%s</code> <b>%.1f%%</b> (%s / %s)",
                    $goal->id,
                    TelegramService::escape($goal->title),
                    $goal->renderBar(),
                    $goal->progressPercentage(),
                    $goal->formatValue($goal->current_value),
                    $goal->formatValue($goal->target_value)
                )
            );

            return;
        }

        if ($parsed['type'] === 'lifestyle') {
            $log = LifestyleLog::query()->create([
                'category' => $parsed['category'],
                'activity' => mb_substr((string) $parsed['activity'], 0, 255),
                'duration_minutes' => (int) $parsed['duration_minutes'],
                'notes' => $parsed['notes'],
                'logged_at' => now('Asia/Jakarta'),
            ]);

            $emoji = $log->category === LifestyleLog::CATEGORY_WORKOUT ? '🏋️' : '🎮';
            $this->telegram->sendMessage(
                $chatId,
                sprintf(
                    "🤖%s <b>AI → %s (#%d)</b>\n• %s — <b>%d menit</b>",
                    $emoji,
                    ucfirst($log->category),
                    $log->id,
                    TelegramService::escape($log->activity),
                    $log->duration_minutes
                )
            );

            return;
        }

        if ($parsed['type'] === 'trade') {
            $trade = TradeLog::query()->create([
                'pair' => 'XAUUSD',
                'result' => $parsed['result'],
                'pnl_amount' => (float) $parsed['pnl_amount'],
                'notes' => $parsed['notes'],
                'traded_at' => now('Asia/Jakarta'),
            ]);

            $this->telegram->sendMessage(
                $chatId,
                sprintf(
                    "🤖📈 <b>AI → Trade XAUUSD (#%d)</b>\n• %s | PnL: <b>%s</b>",
                    $trade->id,
                    strtoupper($trade->result),
                    number_format((float) $trade->pnl_amount, 2, '.', ',')
                )
            );

            return;
        }

        if ($parsed['type'] === 'attendance') {
            $schedule = $this->studentLife->findScheduleForAttendance((string) $parsed['course_name']);
            $courseName = $schedule?->course_name ?: (string) $parsed['course_name'];
            if ($courseName === '') {
                $this->telegram->sendMessage($chatId, '⚠️ Tidak ada jadwal kuliah hari ini. Sebutkan nama mata kuliahnya.');

                return;
            }

            $attendance = $this->studentLife->recordAttendance($schedule, $courseName, $parsed['status'], $parsed['notes']);
            $this->telegram->sendMessage(
                $chatId,
                sprintf(
                    "🤖🎓 <b>AI → Absensi (#%d)</b>\n• %s (Pertemuan #%d) — <b>%s</b>",
                    $attendance->id,
                    TelegramService::escape($attendance->course_name),
                    $attendance->meeting_number,
                    strtoupper($attendance->status)
                )
            );

            return;
        }

        $note = Note::query()->create([
            'title' => $parsed['title'],
            'content' => $parsed['content'],
            'tags' => $parsed['tags'],
        ]);

        $this->telegram->sendMessage(
            $chatId,
            sprintf(
                "🤖🧠 <b>AI → Catatan (#%d)</b>\n%s",
                $note->id,
                TelegramService::escape(mb_substr($note->content, 0, 160))
            )
        );
    }

    /**
     * @param  array<string, mixed>  $callbackQuery
     */
    protected function handleCallbackQuery(array $callbackQuery, string $chatId): void
    {
        $callbackId = (string) ($callbackQuery['id'] ?? '');
        $data = (string) ($callbackQuery['data'] ?? '');
        $messageId = (int) data_get($callbackQuery, 'message.message_id', 0);
        $originalText = (string) data_get($callbackQuery, 'message.text', '');

        if (preg_match('/^(done_task|del_task|done_betta):(\d+)$/', $data, $matches) !== 1) {
            $this->telegram->answerCallbackQuery($callbackId, 'Aksi tidak valid.');

            return;
        }

        $action = $matches[1];
        $id = (int) $matches[2];

        if ($action === 'done_task') {
            $task = Task::query()->find($id);
            if ($task === null) {
                $this->telegram->answerCallbackQuery($callbackId, "Tugas #{$id} tidak ditemukan.");

                return;
            }

            $task->update(['status' => Task::STATUS_DONE]);
            $this->telegram->answerCallbackQuery($callbackId, "✅ Tugas #{$id} selesai!");

            $this->refreshMessageAfterCallback($chatId, $messageId, $originalText, "✅ Tugas #{$id} ditandai selesai.");

            return;
        }

        if ($action === 'del_task') {
            $task = Task::query()->find($id);
            if ($task === null) {
                $this->telegram->answerCallbackQuery($callbackId, "Tugas #{$id} sudah dihapus.");

                return;
            }

            $task->delete();
            $this->telegram->answerCallbackQuery($callbackId, "🗑️ Tugas #{$id} dihapus.");

            $this->refreshMessageAfterCallback($chatId, $messageId, $originalText, "🗑️ Tugas #{$id} dihapus.");

            return;
        }

        if ($action === 'done_betta') {
            $betta = BettaSchedule::query()->find($id);
            if ($betta === null) {
                $this->telegram->answerCallbackQuery($callbackId, "Jadwal cupang #{$id} tidak ditemukan.");

                return;
            }

            $betta->update(['last_done_at' => now('Asia/Jakarta')]);
            $this->telegram->answerCallbackQuery(
                $callbackId,
                "✅ {$betta->tank_name} ({$betta->activityLabel()}) selesai!"
            );

            $this->refreshMessageAfterCallback(
                $chatId,
                $messageId,
                $originalText,
                "✅ {$betta->tank_name} ({$betta->activityLabel()}) selesai dicatat."
            );
        }
    }

    protected function refreshMessageAfterCallback(
        string $chatId,
        int $messageId,
        string $originalText,
        string $banner,
    ): void {
        if ($messageId <= 0) {
            return;
        }

        if (str_contains($originalText, 'Daftar Tugas Pending')) {
            $payload = $this->messages->buildPendingTasksMessage($banner);
            $this->telegram->editMessageText($chatId, $messageId, $payload['text'], $payload['reply_markup']);

            return;
        }

        if (str_contains($originalText, 'Jadwal Perawatan Cupang')) {
            $payload = $this->messages->buildBettaTodayMessage(null, $banner);
            $this->telegram->editMessageText($chatId, $messageId, $payload['text'], $payload['reply_markup']);

            return;
        }

        if (str_contains($originalText, 'Morning Briefing')) {
            $payload = $this->messages->buildMorningBriefing();
            $this->telegram->editMessageText(
                $chatId,
                $messageId,
                $payload['text']."\n\n<i>".TelegramService::escape($banner).'</i>',
                $payload['reply_markup'] ?? ['inline_keyboard' => []]
            );

            return;
        }

        $this->telegram->editMessageText(
            $chatId,
            $messageId,
            TelegramService::escape($originalText)."\n\n<b>".TelegramService::escape($banner).'</b>',
            ['inline_keyboard' => []]
        );
    }

    protected function parseDateTime(string $input): ?Carbon
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $input) === 1) {
            $input .= ' 23:59';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}$/', $input) === 1) {
            try {
                return Carbon::createFromFormat('Y-m-d H:i', $input, 'Asia/Jakarta');
            } catch (Throwable) {
                return null;
            }
        }

        try {
            return Carbon::parse($input, 'Asia/Jakarta');
        } catch (Throwable) {
            return null;
        }
    }

    protected function parseAmount(string $raw): int
    {
        $normalized = mb_strtolower(trim($raw));
        $normalized = str_replace(['rp', 'idr', ' '], '', $normalized);

        if (preg_match('/^(\d+(?:[.,]\d+)?)(rb|k)$/', $normalized, $matches) === 1) {
            return (int) round((float) str_replace(',', '.', $matches[1]) * 1000);
        }

        if (preg_match('/^(\d+(?:[.,]\d+)?)(jt|m)$/', $normalized, $matches) === 1) {
            return (int) round((float) str_replace(',', '.', $matches[1]) * 1000000);
        }

        $digits = preg_replace('/[^\d]/', '', $normalized) ?? '';

        return (int) $digits;
    }
}
