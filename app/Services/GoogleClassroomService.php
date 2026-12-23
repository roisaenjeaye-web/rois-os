<?php

namespace App\Services;

use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class GoogleClassroomService
{
    public function isConfigured(): bool
    {
        return trim((string) config('services.google_classroom.client_id')) !== ''
            && trim((string) config('services.google_classroom.client_secret')) !== ''
            && trim((string) config('services.google_classroom.refresh_token')) !== '';
    }

    /**
     * @return array{configured: bool, courses: int, created: int, updated: int, skipped: int}
     */
    public function sync(): array
    {
        if (! $this->isConfigured()) {
            return [
                'configured' => false,
                'courses' => 0,
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
            ];
        }

        $accessToken = $this->fetchAccessToken();
        $courses = $this->fetchActiveCourses($accessToken);

        if ($courses === []) {
            return [
                'configured' => true,
                'courses' => 0,
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
            ];
        }

        $responses = Http::pool(function (Pool $pool) use ($accessToken, $courses): array {
            $requests = [];

            foreach ($courses as $course) {
                $courseId = (string) ($course['id'] ?? '');
                if ($courseId === '') {
                    continue;
                }

                $requests[] = $pool->as("work_{$courseId}")
                    ->withToken($accessToken)
                    ->timeout(3)
                    ->connectTimeout(2)
                    ->get("https://classroom.googleapis.com/v1/courses/{$courseId}/courseWork", [
                        'courseWorkStates' => 'PUBLISHED',
                        'pageSize' => 50,
                    ]);

                $requests[] = $pool->as("sub_{$courseId}")
                    ->withToken($accessToken)
                    ->timeout(3)
                    ->connectTimeout(2)
                    ->get("https://classroom.googleapis.com/v1/courses/{$courseId}/courseWork/-/studentSubmissions", [
                        'userId' => 'me',
                        'pageSize' => 100,
                    ]);
            }

            return $requests;
        });

        $allUids = [];
        foreach ($courses as $course) {
            $courseId = (string) ($course['id'] ?? '');
            if ($courseId === '') {
                continue;
            }
            $workResponse = $responses["work_{$courseId}"] ?? null;
            if (! $workResponse instanceof Response || $workResponse->failed()) {
                continue;
            }
            foreach ((array) data_get($workResponse->json(), 'courseWork', []) as $work) {
                if (is_array($work) && ! empty($work['id'])) {
                    $allUids[] = 'gcr_'.(string) $work['id'];
                }
            }
        }

        $allUids = array_values(array_unique($allUids));
        $existingByUid = $allUids !== []
            ? Task::query()->whereIn('external_uid', $allUids)->get()->keyBy('external_uid')
            : collect();

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($courses as $course) {
            $courseId = (string) ($course['id'] ?? '');
            if ($courseId === '') {
                continue;
            }

            $workResponse = $responses["work_{$courseId}"] ?? null;
            if (! $workResponse instanceof Response || $workResponse->failed()) {
                continue;
            }

            $submissionStates = $this->mapSubmissionStates($responses["sub_{$courseId}"] ?? null);
            $courseName = trim((string) ($course['name'] ?? ''));
            $courseWorks = (array) data_get($workResponse->json(), 'courseWork', []);

            foreach ($courseWorks as $work) {
                if (! is_array($work)) {
                    continue;
                }

                $workId = (string) ($work['id'] ?? '');
                $workTitle = trim((string) ($work['title'] ?? ''));
                $deadline = $this->parseDueDate($work['dueDate'] ?? null, $work['dueTime'] ?? null);

                if ($workId === '' || $workTitle === '' || ! $deadline instanceof Carbon) {
                    $skipped++;

                    continue;
                }

                $externalUid = "gcr_{$workId}";
                /** @var ?Task $existing */
                $existing = $existingByUid->get($externalUid);
                $submissionState = strtoupper((string) ($submissionStates[$workId] ?? ''));

                if ($submissionState === 'TURNED_IN') {
                    if ($existing !== null && $existing->status === Task::STATUS_PENDING) {
                        $existing->update(['status' => Task::STATUS_DONE]);
                    }
                    $skipped++;

                    continue;
                }

                $fullTitle = $courseName !== '' ? "[{$courseName}] {$workTitle}" : $workTitle;
                $link = ! empty($work['alternateLink'])
                    ? mb_substr((string) $work['alternateLink'], 0, 1000)
                    : $existing?->link;

                $attributes = [
                    'title' => mb_substr($fullTitle, 0, 255),
                    'source' => Task::SOURCE_KULIAH,
                    'deadline' => $deadline,
                    'link' => $link,
                    'status' => $existing?->status ?? Task::STATUS_PENDING,
                ];

                if ($existing !== null) {
                    $existing->fill($attributes);
                    if ($existing->isDirty()) {
                        $existing->save();
                    }
                    $updated++;
                } else {
                    $createdTask = Task::query()->create(['external_uid' => $externalUid, ...$attributes]);
                    $existingByUid->put($externalUid, $createdTask);
                    $created++;
                }
            }
        }

        return [
            'configured' => true,
            'courses' => count($courses),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
        ];
    }

    protected function fetchAccessToken(): string
    {
        $response = Http::asForm()
            ->timeout(3)
            ->connectTimeout(2)
            ->post('https://oauth2.googleapis.com/token', [
                'client_id' => (string) config('services.google_classroom.client_id'),
                'client_secret' => (string) config('services.google_classroom.client_secret'),
                'refresh_token' => (string) config('services.google_classroom.refresh_token'),
                'grant_type' => 'refresh_token',
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Gagal memperbarui token Google OAuth2 (HTTP '.$response->status().').');
        }

        $token = trim((string) data_get($response->json(), 'access_token', ''));
        if ($token === '') {
            throw new RuntimeException('Access token Google OAuth2 kosong.');
        }

        return $token;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function fetchActiveCourses(string $accessToken): array
    {
        $response = Http::withToken($accessToken)
            ->timeout(3)
            ->connectTimeout(2)
            ->get('https://classroom.googleapis.com/v1/courses', [
                'courseStates' => 'ACTIVE',
                'pageSize' => 30,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Gagal mengambil daftar course Google Classroom (HTTP '.$response->status().').');
        }

        return array_values(array_filter(
            (array) data_get($response->json(), 'courses', []),
            'is_array'
        ));
    }

    /**
     * @return array<string, string>
     */
    protected function mapSubmissionStates(mixed $response): array
    {
        if (! $response instanceof Response || $response->failed()) {
            return [];
        }

        $map = [];
        foreach ((array) data_get($response->json(), 'studentSubmissions', []) as $submission) {
            if (! is_array($submission)) {
                continue;
            }
            $workId = (string) ($submission['courseWorkId'] ?? '');
            if ($workId !== '') {
                $map[$workId] = (string) ($submission['state'] ?? '');
            }
        }

        return $map;
    }

    protected function parseDueDate(mixed $dueDate, mixed $dueTime): ?Carbon
    {
        if (! is_array($dueDate) || empty($dueDate['year']) || empty($dueDate['month']) || empty($dueDate['day'])) {
            return null;
        }

        $year = (int) $dueDate['year'];
        $month = (int) $dueDate['month'];
        $day = (int) $dueDate['day'];

        try {
            if (is_array($dueTime) && (isset($dueTime['hours']) || isset($dueTime['minutes']))) {
                $hours = (int) ($dueTime['hours'] ?? 0);
                $minutes = (int) ($dueTime['minutes'] ?? 0);
                $seconds = (int) ($dueTime['seconds'] ?? 0);

                return Carbon::create($year, $month, $day, $hours, $minutes, $seconds, 'UTC')
                    ->setTimezone('Asia/Jakarta');
            }

            return Carbon::create($year, $month, $day, 23, 59, 0, 'Asia/Jakarta');
        } catch (Throwable) {
            return null;
        }
    }
}
