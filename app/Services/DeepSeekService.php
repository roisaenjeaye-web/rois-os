<?php

namespace App\Services;

use App\Models\Cashflow;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class DeepSeekService
{
    /**
     * @return array<string, mixed>
     */
    public function parseFreeText(string $text): array
    {
        $apiKey = (string) config('services.openrouter.api_key');
        if ($apiKey === '') {
            throw new RuntimeException('OPENROUTER_API_KEY belum dikonfigurasi.');
        }

        $model = (string) config('services.openrouter.model', 'deepseek/deepseek-chat');
        $baseUrl = rtrim((string) config('services.openrouter.base_url', 'https://openrouter.ai/api/v1'), '/');
        $nowWib = now('Asia/Jakarta');

        $systemPrompt = <<<PROMPT
Kamu adalah parser data terstruktur untuk asisten pribadi "rois-os" (timezone Asia/Jakarta / WIB).
Waktu saat ini: {$nowWib->format('Y-m-d H:i')} ({$nowWib->englishDayOfWeek}).

Ekstrak teks pengguna menjadi SATU objek JSON valid TANPA markdown atau penjelasan tambahan.
Nilai "type" WAJIB salah satu dari: "task", "cashflow", atau "note".

Aturan field berdasarkan "type":
1. Jika "type" = "task" (tugas, PR, deadline, reminder, agenda dengan tenggat):
   - "title": string judul tugas yang ringkas dan jelas
   - "source": "kuliah" atau "pribadi"
   - "deadline": string format "YYYY-MM-DD HH:MM" dalam WIB (jika jam tidak disebut gunakan "23:59"; jika tanggal tidak disebut gunakan besok "23:59")
   - "link": string URL jika ada, atau null

2. Jika "type" = "cashflow" (pengeluaran, pemasukan, belanja, bayar, jajan, gaji, transfer masuk):
   - "cashflow_type": "income" atau "expense"
   - "amount": integer nominal Rupiah murni (contoh: "25rb" -> 25000, "1.5jt" -> 1500000)
   - "category": string kategori singkat (contoh: "Makan", "Transport", "Kuliah", "Cupang", "Gaji", "Lainnya")
   - "notes": string keterangan tambahan atau null

3. Jika "type" = "note" (catatan cepat, ide, link referensi, kutipan, rangkuman, hal yang tidak cocok dengan task/cashflow):
   - "title": string judul singkat atau null
   - "content": string isi catatan lengkap
   - "tags": string tag dipisah koma tanpa #, contoh: "ide,kuliah" atau null
PROMPT;

        $response = Http::withToken($apiKey)
            ->timeout(5)
            ->connectTimeout(2)
            ->withHeaders([
                'HTTP-Referer' => (string) config('app.url', 'https://rois-os.vercel.app'),
                'X-Title' => (string) config('app.name', 'rois-os'),
            ])
            ->post("{$baseUrl}/chat/completions", [
                'model' => $model,
                'temperature' => 0.1,
                'max_tokens' => 300,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => trim($text)],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('OpenRouter API error: HTTP '.$response->status());
        }

        $rawContent = (string) data_get($response->json(), 'choices.0.message.content', '');
        $decoded = $this->decodeJsonContent($rawContent);

        return $this->normalizePayload($decoded, $text);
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
            if (! in_array($source, [Task::SOURCE_KULIAH, Task::SOURCE_PRIBADI], true)) {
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
