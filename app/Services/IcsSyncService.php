<?php

namespace App\Services;

use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class IcsSyncService
{
    /**
     * @return array{configured: bool, total_events: int, created: int, updated: int, skipped: int}
     */
    public function sync(?string $overrideUrl = null): array
    {
        $url = trim((string) ($overrideUrl ?? config('services.rois.campus_ics_url', '')));

        if ($url === '') {
            return [
                'configured' => false,
                'total_events' => 0,
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
            ];
        }

        $response = Http::timeout(3)
            ->connectTimeout(2)
            ->get($url);

        if ($response->failed()) {
            throw new RuntimeException("Gagal mengunduh kalender ICS (HTTP {$response->status()}).");
        }

        $events = $this->parseEvents($response->body());
        $uids = array_values(array_unique(array_filter(array_map(
            static fn (array $e): string => trim((string) ($e['uid'] ?? '')),
            $events
        ))));

        $existingByUid = $uids !== []
            ? Task::query()->whereIn('external_uid', $uids)->get()->keyBy('external_uid')
            : collect();

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($events as $event) {
            $uid = trim((string) ($event['uid'] ?? ''));
            $summary = $event['summary'] ?? '';
            $deadline = $event['deadline'] ?? null;

            if ($uid === '' || $summary === '' || ! $deadline instanceof Carbon) {
                $skipped++;

                continue;
            }

            /** @var ?Task $existing */
            $existing = $existingByUid->get($uid);
            $attributes = [
                'title' => mb_substr($summary, 0, 255),
                'source' => Task::SOURCE_KULIAH,
                'deadline' => $deadline,
                'link' => $event['link'] ?? $existing?->link,
                'status' => $existing?->status ?? Task::STATUS_PENDING,
            ];

            if ($existing !== null) {
                $existing->fill($attributes);
                if ($existing->isDirty()) {
                    $existing->save();
                }
                $updated++;
            } else {
                $createdTask = Task::query()->create(['external_uid' => $uid, ...$attributes]);
                $existingByUid->put($uid, $createdTask);
                $created++;
            }
        }

        return [
            'configured' => true,
            'total_events' => count($events),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
        ];
    }

    /**
     * @return list<array{uid: string, summary: string, deadline: ?Carbon, link: ?string}>
     */
    public function parseEvents(string $icsContent): array
    {
        $unfolded = preg_replace("/\r\n[ \t]|\n[ \t]/", '', $icsContent) ?? $icsContent;
        $lines = preg_split("/\r\n|\n|\r/", $unfolded) ?: [];

        $events = [];
        $current = null;

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($trimmed === 'BEGIN:VEVENT') {
                $current = [
                    'uid' => '',
                    'summary' => '',
                    'dtend' => null,
                    'dtstart' => null,
                    'dtend_params' => '',
                    'dtstart_params' => '',
                    'url' => null,
                    'description' => null,
                ];

                continue;
            }

            if ($trimmed === 'END:VEVENT') {
                if ($current !== null) {
                    $deadline = $current['dtend'] ?? $current['dtstart'];
                    $link = $current['url'] ?: $this->extractFirstUrl($current['description']);

                    $events[] = [
                        'uid' => $current['uid'],
                        'summary' => $current['summary'],
                        'deadline' => $deadline,
                        'link' => $link,
                    ];

                    $current = null;
                }

                continue;
            }

            if ($current === null || ! str_contains($line, ':')) {
                continue;
            }

            [$rawProperty, $value] = explode(':', $line, 2);
            $parts = explode(';', $rawProperty);
            $name = strtoupper(trim($parts[0]));
            $params = count($parts) > 1 ? implode(';', array_slice($parts, 1)) : '';

            if ($name === 'UID') {
                $current['uid'] = trim($value);
            } elseif ($name === 'SUMMARY') {
                $current['summary'] = $this->unescapeIcsText($value);
            } elseif ($name === 'DTEND') {
                $current['dtend'] = $this->parseIcsDate(trim($value), $params);
            } elseif ($name === 'DTSTART') {
                $current['dtstart'] = $this->parseIcsDate(trim($value), $params);
            } elseif ($name === 'URL') {
                $current['url'] = trim($value) !== '' ? trim($value) : null;
            } elseif ($name === 'DESCRIPTION') {
                $current['description'] = $this->unescapeIcsText($value);
            }
        }

        return $events;
    }

    protected function parseIcsDate(string $value, string $params = ''): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        $timezone = 'Asia/Jakarta';
        if (preg_match('/TZID=([^;:]+)/i', $params, $matches) === 1) {
            $candidateTz = trim($matches[1], "\"' ");
            if (in_array($candidateTz, timezone_identifiers_list(), true)) {
                $timezone = $candidateTz;
            }
        }

        try {
            if (preg_match('/^\d{8}$/', $value) === 1) {
                return Carbon::createFromFormat('Ymd H:i:s', "{$value} 23:59:00", 'Asia/Jakarta');
            }

            if (preg_match('/^(\d{8})T(\d{6})Z$/', $value, $matches) === 1) {
                return Carbon::createFromFormat('YmdHis', $matches[1].$matches[2], 'UTC')
                    ->setTimezone('Asia/Jakarta');
            }

            if (preg_match('/^(\d{8})T(\d{6})$/', $value, $matches) === 1) {
                return Carbon::createFromFormat('YmdHis', $matches[1].$matches[2], $timezone)
                    ->setTimezone('Asia/Jakarta');
            }

            return Carbon::parse($value, $timezone)->setTimezone('Asia/Jakarta');
        } catch (Throwable) {
            return null;
        }
    }

    protected function unescapeIcsText(string $value): string
    {
        return trim(str_replace(
            ['\\n', '\\N', '\\,', '\\;', '\\\\'],
            ["\n", "\n", ',', ';', '\\'],
            $value
        ));
    }

    protected function extractFirstUrl(?string $text): ?string
    {
        if (empty($text)) {
            return null;
        }

        if (preg_match('/https?:\/\/[^\s<>"\'\)]+/i', $text, $matches) === 1) {
            return mb_substr($matches[0], 0, 1000);
        }

        return null;
    }
}
