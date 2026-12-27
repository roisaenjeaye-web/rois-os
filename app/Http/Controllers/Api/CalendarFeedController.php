<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CalendarService;
use App\Services\Security\OwnerSecurityService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CalendarFeedController extends Controller
{
    public function __invoke(Request $request, CalendarService $calendar, OwnerSecurityService $sec): Response
    {
        $provided = trim((string) $request->query('token', ''));
        $expected = $sec->getOrCreateIcsToken();
        if (strlen($provided) !== 64 || ! ctype_xdigit($provided) || ! hash_equals($expected, $provided)) {
            return response('Unauthorized', 403, ['Content-Type' => 'text/plain; charset=utf-8']);
        }
        return response($calendar->generateIcsFeed(), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="rois-os.ics"',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }
}
