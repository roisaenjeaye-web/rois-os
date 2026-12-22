<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TaskSyncController extends Controller
{
    public function sync(Request $request): JsonResponse
    {
        $secret = (string) config('services.rois.cron_secret');
        $providedSecret = (string) $request->header('X-Cron-Secret', '');

        if ($secret === '' || $providedSecret === '' || ! hash_equals($secret, $providedSecret)) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 403);
        }

        $payload = $request->json()->all();
        if ($payload === []) {
            $payload = $request->all();
        }

        $items = array_is_list($payload) ? $payload : ($payload['tasks'] ?? $payload);

        $validator = Validator::make(
            ['tasks' => $items],
            [
                'tasks' => ['present', 'array'],
                'tasks.*.external_uid' => ['required', 'string', 'max:255'],
                'tasks.*.title' => ['required', 'string', 'max:255'],
                'tasks.*.deadline' => ['required', 'date'],
                'tasks.*.link' => ['nullable', 'string', 'max:1000'],
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'message' => 'Invalid task payload.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validatedTasks = $validator->validated()['tasks'];
        $created = 0;
        $updated = 0;

        foreach ($validatedTasks as $item) {
            $uid = trim((string) $item['external_uid']);
            $existing = Task::query()->where('external_uid', $uid)->first();

            $task = Task::updateOrCreate(
                ['external_uid' => $uid],
                [
                    'title' => mb_substr(trim((string) $item['title']), 0, 255),
                    'source' => Task::SOURCE_KULIAH,
                    'deadline' => Carbon::parse((string) $item['deadline'], 'Asia/Jakarta'),
                    'link' => ! empty($item['link']) ? mb_substr(trim((string) $item['link']), 0, 1000) : $existing?->link,
                    'status' => $existing?->status ?? Task::STATUS_PENDING,
                ]
            );

            if ($task->wasRecentlyCreated) {
                $created++;
            } else {
                $updated++;
            }
        }

        return response()->json([
            'ok' => true,
            'received' => count($validatedTasks),
            'created' => $created,
            'updated' => $updated,
        ]);
    }
}
