<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CalendarService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CalendarFeedController extends Controller
{
    public function __invoke(Request $request, CalendarService $calendar): Response
    {
        $secret = (string) config('services.rois.cron_secret');
        $providedToken = (string) $request->query('token', '');

        if ($secret === '' || $providedToken === '' || ! hash_equals($secret, $providedToken)) {
            return response('Unauthorized', 403, ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        $icsContent = $calendar->generateIcsFeed();

        return response($icsContent, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="rois-os.ics"',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }
}
