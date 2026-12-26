<?php

namespace App\Services;

use App\Models\Cashflow;
use App\Models\CourseAttendance;
use App\Models\Goal;
use App\Models\LifestyleLog;
use App\Models\Task;
use App\Models\TradeLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class DeepSeekService
{
    public function isConfigured(): bool
    {
        return trim((string) config('services.deepseek.api_key')) !== ''
            || trim((string) config('services.openrouter.api_key')) !== '';
    }

    /**
     * @return array<string, mixed>
     */
    public function parseFreeText(string $text): array
    {
        $nowWib = now('Asia/Jakarta');

        $activeGoalsList = Goal::query()
            ->active()
            ->orderBy('id')
            ->limit(12)
            ->get(['id', 'category', 'title', 'current_value', 'target_value', 'unit'])
            ->map(fn (Goal $g): string => "#{$g->id} [{$g->category}] {$g->title} ({$g->current_value}/{$g->target_value} {$g->unit})")
            ->implode('; ');

        $goalsContext = $activeGoalsList !== '' ? $activeGoalsList : 'Belum ada goals aktif.';

        $systemPrompt = <<<PROMPT
Kamu adalah parser data terstruktur untuk asisten pribadi "rois-os" (timezone Asia/Jakarta / WIB).
Waktu saat ini: {$nowWib->format('Y-m-d H:i')} ({$nowWib->englishDayOfWeek}).
Daftar Goals aktif: {$goalsContext}

Ekstrak teks pengguna menjadi SATU objek JSON valid TANPA markdown atau penjelasan tambahan.
Nilai "type" WAJIB salah satu dari: "task", "cashflow", "note", "goal_progress", "lifestyle", "trade", atau "attendance".

Aturan field berdasarkan "type":
1. "task" (tugas, PR, janji temu, jadwal penting, reminder dengan tenggat):
   - "title": string judul tugas/janji yang ringkas dan jelas
   - "source": "kuliah", "pribadi", "janji", atau "urgent"
   - "deadline": string format "YYYY-MM-DD HH:MM" WIB (default "23:59", jika tanpa tanggal gunakan besok "23:59")
   - "link": string URL jika ada, atau null

2. "cashflow" (pengeluaran, pemasukan, belanja, bayar, jajan, gaji, transfer masuk):
   - "cashflow_type": "income" atau "expense"
   - "amount": integer nominal Rupiah murni (contoh: "25rb" -> 25000, "1.5jt" -> 1500000)
   - "category": string kategori singkat (contoh: "Makan", "Transport", "Kuliah", "Cupang", "Gaji", "Lainnya")
   - "notes": string keterangan tambahan atau null

3. "goal_progress" (menabung, setor investasi, beli emas/RDN untuk target, atau progres belajar/ilmu/membaca buku/kursus):
   - "goal_category": "finance" atau "knowledge"
   - "goal_title": string judul goal yang cocok (samakan dengan daftar Goals aktif bila relevan, atau buat judul singkat baru)
   - "delta": integer tambahan progres (Rupiah untuk finance; angka jam/bab/modul/persen untuk knowledge)
   - "target_value": integer target baru jika user membuat goal baru (atau 100 untuk knowledge / 1000000 untuk finance jika tidak disebut)
   - "unit": string satuan (contoh: "Rp", "jam", "modul", "bab", "%")
   - "notes": string atau null

4. "lifestyle" (aktivitas olahraga/workout/gym/lari ATAU main game):
   - "category": "workout" atau "gaming"
   - "activity": string nama olahraga atau nama game
   - "duration_minutes": integer durasi menit (default 45 untuk workout, 60 untuk gaming)
   - "notes": string atau null

5. "trade" (hasil trading XAUUSD / gold):
   - "result": "win", "loss", atau "be"
   - "pnl_amount": number nominal PnL
   - "notes": string atau null

6. "attendance" (absensi atau kehadiran kuliah):
   - "status": "hadir", "izin", "sakit", atau "alpa"
   - "course_name": string nama mata kuliah atau "" jika tidak disebut
   - "notes": string atau null

7. "note" (catatan cepat, ide, link referensi, kutipan, rangkuman):
   - "title": string judul singkat atau null
   - "content": string isi catatan lengkap
   - "tags": string tag dipisah koma tanpa #, contoh: "ide,kuliah" atau null
PROMPT;

        $rawContent = $this->requestChatCompletion([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => trim($text)],
        ], jsonMode: true, maxTokens: 900, temperature: 0.1, timeoutSeconds: 12);

        $decoded = $this->decodeJsonContent($rawContent);

        return $this->normalizePayload($decoded, $text);
    }

    /**
     * @param  array<string, mixed>  $contextSnapshot
     */
    public function askCoach(string $question, array $contextSnapshot): string
    {
        $nowWib = now('Asia/Jakarta');
        $contextJson = json_encode($contextSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        $systemPrompt = <<<PROMPT
Kamu adalah AI Personal Coach & Strategist di aplikasi "rois-os" untuk seorang mahasiswa yang juga berbisnis (Kingdom Jockey), trading XAUUSD, memelihara cupang, workout, dan sesekali gaming.
Waktu saat ini: {$nowWib->format('Y-m-d H:i')} WIB ({$nowWib->englishDayOfWeek}).

Data ringkas pengguna saat ini (JSON):
{$contextJson}

Instruksi:
- Jawab dalam bahasa Indonesia yang santai, to-the-point, suportif, dan praktis.
- Rujuk angka/status nyata dari data JSON di atas (saldo, budget, goals uang/ilmu, tugas pending, absensi, workout/gaming, Kingdom Jockey, trading) secara akurat.
- Jangan mengarang data yang tidak ada. Maksimal 220 kata agar nyaman dibaca di Telegram & mobile.
PROMPT;

        $reply = $this->requestChatCompletion([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => trim($question)],
        ], jsonMode: false, maxTokens: 900, temperature: 0.4, timeoutSeconds: 12);

        return trim($reply);
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     */
    protected function requestChatCompletion(
        array $messages,
        bool $jsonMode = false,
        int $maxTokens = 300,
        float $temperature = 0.1,
        int $timeoutSeconds = 5,
    ): string {
        $provider = $this->resolveProvider();

        $body = [
            'model' => $provider['model'],
            'stream' => false,
            'temperature' => $temperature,
            'max_tokens' => $maxTokens,
            'messages' => $messages,
        ];

        if ($jsonMode && ! str_contains($provider['base_url'], '9router')) {
            $body['response_format'] = ['type' => 'json_object'];
        }

        $headers = [];
        if ($provider['provider'] === 'openrouter') {
            $headers = [
                'HTTP-Referer' => (string) config('app.url', 'https://rois-os.vercel.app'),
                'X-Title' => (string) config('app.name', 'rois-os'),
            ];
        }

        $response = Http::withToken($provider['api_key'])
            ->timeout($timeoutSeconds)
            ->connectTimeout(2)
            ->withHeaders($headers)
            ->post("{$provider['base_url']}/chat/completions", $body);

        if ($response->failed()) {
            throw new RuntimeException("{$provider['label']} API error: HTTP ".$response->status());
        }

        $content = (string) data_get($response->json(), 'choices.0.message.content', '');
        if (trim($content) === '') {
            throw new RuntimeException("Respons {$provider['label']} kosong.");
        }

        return $content;
    }

    /**
     * @return array{provider: string, label: string, api_key: string, base_url: string, model: string}
     */
    protected function resolveProvider(): array
    {
        $directKey = trim((string) config('services.deepseek.api_key'));
        if ($directKey !== '') {
            $directModel = trim((string) config('services.deepseek.model', 'deepseek-chat'));
            $directModel = preg_replace('/^deepseek\//', '', $directModel) ?: 'deepseek-chat';

            return [
                'provider' => 'deepseek',
                'label' => 'DeepSeek',
                'api_key' => $directKey,
                'base_url' => rtrim((string) config('services.deepseek.base_url', 'https://api.deepseek.com/v1'), '/'),
                'model' => $directModel,
            ];
        }

        $openRouterKey = trim((string) config('services.openrouter.api_key'));
        if ($openRouterKey !== '') {
            // Auto-detect direct DeepSeek keys ("sk-..." without "sk-or-") placed in OPENROUTER_API_KEY
            if (str_starts_with($openRouterKey, 'sk-') && ! str_starts_with($openRouterKey, 'sk-or-')) {
                return [
                    'provider' => 'deepseek',
                    'label' => 'DeepSeek',
                    'api_key' => $openRouterKey,
                    'base_url' => rtrim((string) config('services.deepseek.base_url', 'https://api.deepseek.com/v1'), '/'),
                    'model' => trim((string) config('services.deepseek.model', 'deepseek-chat')),
                ];
            }

            return [
                'provider' => 'openrouter',
                'label' => 'OpenRouter',
                'api_key' => $openRouterKey,
                'base_url' => rtrim((string) config('services.openrouter.base_url', 'https://openrouter.ai/api/v1'), '/'),
                'model' => trim((string) config('services.openrouter.model', 'deepseek/deepseek-chat')),
            ];
        }

        throw new RuntimeException('DEEPSEEK_API_KEY atau OPENROUTER_API_KEY belum dikonfigurasi.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeJsonContent(string $rawContent): array
    {
        $clean = trim($rawContent);

        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $clean, $matches) === 1) {
            $clean = $matches[1];
        } elseif (preg_match('/(\{.*\})/s', $clean, $matches) === 1) {
            $clean = $matches[1];
        }

        $decoded = json_decode($clean, true);

        if (! is_array($decoded) || ! isset($decoded['type'])) {
            throw new RuntimeException('Respons AI tidak menghasilkan JSON yang valid.');
        }

        return $decoded;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizePayload(array $data, string $originalText): array
    {
        $type = mb_strtolower(trim((string) ($data['type'] ?? '')));

        if ($type === 'task') {
            $source = mb_strtolower(trim((string) ($data['source'] ?? Task::SOURCE_PRIBADI)));
            if (! in_array($source, array_keys(Task::SOURCES), true)) {
                $source = Task::SOURCE_PRIBADI;
            }

            $deadlineRaw = trim((string) ($data['deadline'] ?? ''));
            $deadline = $this->parseDeadline($deadlineRaw);

            return [
                'type' => 'task',
                'title' => trim((string) ($data['title'] ?? '')) ?: mb_substr(trim($originalText), 0, 120),
                'source' => $source,
                'deadline' => $deadline->format('Y-m-d H:i'),
                'link' => ! empty($data['link']) ? (string) $data['link'] : null,
            ];
        }

        if ($type === 'cashflow') {
            $cashflowType = mb_strtolower(trim((string) ($data['cashflow_type'] ?? Cashflow::TYPE_EXPENSE)));
            if (! in_array($cashflowType, [Cashflow::TYPE_INCOME, Cashflow::TYPE_EXPENSE], true)) {
                $cashflowType = Cashflow::TYPE_EXPENSE;
            }

            $amount = (int) preg_replace('/[^\d]/', '', (string) ($data['amount'] ?? '0'));
            if ($amount <= 0) {
                throw new RuntimeException('Nominal cashflow tidak terbaca oleh AI.');
            }

            return [
                'type' => 'cashflow',
                'cashflow_type' => $cashflowType,
                'amount' => $amount,
                'category' => trim((string) ($data['category'] ?? '')) ?: 'Lainnya',
                'notes' => ! empty($data['notes']) ? trim((string) $data['notes']) : null,
            ];
        }

        if ($type === 'goal_progress') {
            $goalCategory = mb_strtolower(trim((string) ($data['goal_category'] ?? Goal::CATEGORY_FINANCE)));
            if (! in_array($goalCategory, [Goal::CATEGORY_FINANCE, Goal::CATEGORY_KNOWLEDGE], true)) {
                $goalCategory = Goal::CATEGORY_FINANCE;
            }

            $delta = max(1, (int) preg_replace('/[^\d]/', '', (string) ($data['delta'] ?? '1')));
            $targetDefault = $goalCategory === Goal::CATEGORY_FINANCE ? max($delta, 1000000) : max($delta, 100);
            $targetValue = max($delta, (int) preg_replace('/[^\d]/', '', (string) ($data['target_value'] ?? (string) $targetDefault)));
            $unit = trim((string) ($data['unit'] ?? '')) ?: ($goalCategory === Goal::CATEGORY_FINANCE ? 'Rp' : 'jam');

            return [
                'type' => 'goal_progress',
                'goal_category' => $goalCategory,
                'goal_title' => trim((string) ($data['goal_title'] ?? '')) ?: mb_substr(trim($originalText), 0, 120),
                'delta' => $delta,
                'target_value' => $targetValue,
                'unit' => mb_substr($unit, 0, 24),
                'notes' => ! empty($data['notes']) ? trim((string) $data['notes']) : null,
            ];
        }

        if ($type === 'lifestyle') {
            $category = mb_strtolower(trim((string) ($data['category'] ?? LifestyleLog::CATEGORY_WORKOUT)));
            if (! in_array($category, [LifestyleLog::CATEGORY_WORKOUT, LifestyleLog::CATEGORY_GAMING], true)) {
                $category = LifestyleLog::CATEGORY_WORKOUT;
            }

            $duration = max(1, (int) preg_replace('/[^\d]/', '', (string) ($data['duration_minutes'] ?? '30')));

            return [
                'type' => 'lifestyle',
                'category' => $category,
                'activity' => trim((string) ($data['activity'] ?? '')) ?: ucfirst($category),
                'duration_minutes' => min(1440, $duration),
                'notes' => ! empty($data['notes']) ? trim((string) $data['notes']) : null,
            ];
        }

        if ($type === 'trade') {
            $result = mb_strtolower(trim((string) ($data['result'] ?? TradeLog::RESULT_WIN)));
            if (! in_array($result, [TradeLog::RESULT_WIN, TradeLog::RESULT_LOSS, TradeLog::RESULT_BE], true)) {
                $result = TradeLog::RESULT_WIN;
            }

            $rawPnl = (float) str_replace([',', '$', '+'], ['.', '', ''], (string) ($data['pnl_amount'] ?? 0));
            if ($result === TradeLog::RESULT_LOSS) {
                $rawPnl = -1 * abs($rawPnl);
            } elseif ($result === TradeLog::RESULT_WIN) {
                $rawPnl = abs($rawPnl);
            }

            return [
                'type' => 'trade',
                'result' => $result,
                'pnl_amount' => round($rawPnl, 2),
                'notes' => ! empty($data['notes']) ? trim((string) $data['notes']) : null,
            ];
        }

        if ($type === 'attendance') {
            $status = mb_strtolower(trim((string) ($data['status'] ?? CourseAttendance::STATUS_HADIR)));
            if (! array_key_exists($status, CourseAttendance::STATUSES)) {
                $status = CourseAttendance::STATUS_HADIR;
            }

            return [
                'type' => 'attendance',
                'status' => $status,
                'course_name' => trim((string) ($data['course_name'] ?? '')),
                'notes' => ! empty($data['notes']) ? trim((string) $data['notes']) : null,
            ];
        }

        if ($type === 'note') {
            $content = trim((string) ($data['content'] ?? ''));
            if ($content === '') {
                $content = trim($originalText);
            }

            return [
                'type' => 'note',
                'title' => ! empty($data['title']) ? trim((string) $data['title']) : null,
                'content' => $content,
                'tags' => ! empty($data['tags']) ? trim((string) $data['tags']) : null,
            ];
        }

        throw new RuntimeException("Tipe ekstraksi AI tidak dikenal: {$type}");
    }

    protected function parseDeadline(string $deadlineRaw): Carbon
    {
        if ($deadlineRaw !== '') {
            try {
                return Carbon::parse($deadlineRaw, 'Asia/Jakarta');
            } catch (Throwable) {
                // Fallback below
            }
        }

        return now('Asia/Jakarta')->addDay()->setTime(23, 59, 0);
    }
}
