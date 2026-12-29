<?php

namespace App\Http\Controllers;

use App\Services\Security\OwnerSecurityService;
use App\Services\Security\SsoHandoffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class SsoLaunchController extends Controller
{
    private const ALLOWED_ROK_NEXT = ['/stok', '/general', '/eco', '/operations', '/developer', '/admin'];

    public function launch(Request $request, string $target, SsoHandoffService $sso, OwnerSecurityService $sec): RedirectResponse
    {
        $targets = (array) config('services.sso.targets', []);
        if (! in_array($target, ['rok-db', 'email-aja'], true) || empty($targets[$target])) {
            abort(404, 'SSO target tidak dikenali.');
        }

        $ownerEmail = $sec->ownerEmail();
        $issued = $sso->issue($target, $ownerEmail);

        $next = trim((string) $request->input('next', ''));
        if ($target === 'rok-db' && ! in_array($next, self::ALLOWED_ROK_NEXT, true)) {
            $next = '/stok';
        }

        try {
            DB::table('sys_auth_audits')->insert([
                'app_name' => 'rois-os',
                'user_email' => $ownerEmail,
                'user_role' => 'owner',
                'event_type' => 'sso_handoff',
                'ip_address' => mb_substr((string) ($request->ip() ?? ''), 0, 45),
                'user_agent' => mb_substr((string) ($request->userAgent() ?? ''), 0, 255),
                'meta_json' => json_encode(['target' => $target, 'next' => $next ?: null, 'jti' => $issued['jti']]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (Throwable) {}

        $baseUrl = rtrim((string) $targets[$target], '/');
        $redirectUrl = $baseUrl.'/auth/sso?token='.urlencode($issued['token']);
        if ($target === 'rok-db' && $next !== '' && $next !== '/stok') {
            $redirectUrl .= '&next='.urlencode($next);
        }

        return redirect()->away($redirectUrl)->header('Cache-Control', 'no-store, private');
    }
}
