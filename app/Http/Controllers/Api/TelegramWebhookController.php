<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BettaSchedule;
use App\Models\BudgetSetting;
use App\Models\Cashflow;
use App\Models\ClassSchedule;
use App\Models\Note;
use App\Models\Task;
use App\Models\TradeLog;
use App\Services\BudgetService;
use App\Services\DeepSeekService;
use App\Services\GoogleClassroomService;
use App\Services\IcsSyncService;
use App\Services\NotifyService;
use App\Services\RoisMessageBuilder;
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
            '/jadwal' => $this->handleJadwal($args, $chatId),
            '/tugas' => $this->handleTugas($args, $chatId),
            '/list' => $this->handleList($chatId),
            '/edit' => $this->handleEdit($args, $chatId),
            '/cupang' => $this->handleCupang($chatId),
            '/catat' => $this->handleCatat($args, $chatId),
            '/setlimit' => $this->handleSetLimit($args, $chatId),
            '/keuangan', '/duit' => $this->handleKeuangan($chatId),
            '/trade' => $this->handleTrade($args, $chatId),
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
            '<b>📚 Kuliah & Tugas</b>',
            '• /jadwal — Jadwal kuliah hari ini',
            '• /jadwal [hari] — Jadwal hari tertentu (mis: /jadwal senin)',
            '• /tugas [judul] | [YYYY-MM-DD HH:MM] — Tambah tugas langsung (Rp0)',
            '• /list — Lihat tugas pending + tombol selesai/hapus',
            '• /edit [id] [YYYY-MM-DD HH:MM] — Revisi deadline tugas',
            '• /sync — Sinkronkan kalender LMS (.ics)',
            '',
            '<b>🐟 Perawatan Cupang</b>',
            '• /cupang — Jadwal cupang aktif hari ini + tombol selesai',
            '',
            '<b>💰 Keuangan & Trading</b>',
            '• /catat [masuk|keluar] [nominal] [kategori] [catatan]',
            '• /keuangan (atau /duit) — Pengeluaran hari ini & sisa budget',
            '• /setlimit [harian|mingguan|bulanan|besar] [nominal]',
            '• /trade [win|loss|be] [nominal_pnl] [catatan]',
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

    protected function handleTugas(string $args, string $chatId): void
    {
        if (! str_contains($args, '|')) {
            $this->telegram->sendMessage(
                $chatId,
                "⚠️ Format salah.\nGunakan: <code>/tugas [judul] | [YYYY-MM-DD HH:MM]</code>\nContoh: <code>/tugas Makalah AI | 2026-12-25 23:59</code>"
            );

            return;
        }

        $segments = array_map('trim', explode('|', $args, 3));
        $title = $segments[0] ?? '';
        $deadlineRaw = $segments[1] ?? '';
        $sourceRaw = mb_strtolower($segments[2] ?? Task::SOURCE_PRIBADI);
        $source = in_array($sourceRaw, [Task::SOURCE_KULIAH, Task::SOURCE_PRIBADI], true)
            ? $sourceRaw
            : Task::SOURCE_PRIBADI;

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
