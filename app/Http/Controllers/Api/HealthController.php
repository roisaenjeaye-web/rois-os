<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $connected = true;
        try {
            DB::connection()->getPdo();
        } catch (Throwable) {
            $connected = false;
        }

        return response()->json([
            'ok' => $connected,
            'service' => 'rois-os',
        ], $connected ? 200 : 503);
    }
}
