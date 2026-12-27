<?php
namespace App\Http\Controllers;

use App\Services\Security\OwnerSecurityService;
use App\Services\Security\TotpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class OwnerSecurityController extends Controller
{
    protected function audit(Request $request, string $eventType, ?string $role = 'owner'): void
    {
        try {
            DB::table('sys_auth_audits')->insert([
                'app_name' => 'rois-os',
                'user_email' => (string) $request->session()->get('rois_owner_username', 'owner'),
                'user_role' => $role, 'event_type' => $eventType,
                'ip_address' => mb_substr((string) ($request->ip() ?? ''), 0, 45),
                'user_agent' => mb_substr((string) ($request->userAgent() ?? ''), 0, 255),
                'meta_json' => json_encode([]), 'created_at' => now('Asia/Jakarta'),
            ]);
        } catch (Throwable) {}
    }

    protected function logAdminAction(Request $request, string $type, string $target, string $status = 'success'): void
    {
        try {
            DB::table('sys_admin_actions')->insert([
                'actor_email' => (string) $request->session()->get('rois_owner_username', 'owner'),
                'action_type' => $type, 'target' => mb_substr($target, 0, 191),
                'payload_json' => json_encode([]), 'result_status' => $status,
                'ip_address' => mb_substr((string) ($request->ip() ?? ''), 0, 45),
                'created_at' => now('Asia/Jakarta'),
            ]);
        } catch (Throwable) {}
    }

    public function showTwoFactorChallenge(Request $request, OwnerSecurityService $sec): View|RedirectResponse
    {
        if (! $sec->isTwoFactorEnabled() || $request->session()->get('rois_owner_2fa_verified') === true) {
            return redirect()->route('dashboard');
        }
        return view('auth.two-factor');
    }

    public function verifyTwoFactorChallenge(Request $request, OwnerSecurityService $sec): RedirectResponse|JsonResponse
    {
        $v = $request->validate(['code' => ['required', 'string', 'max:32']]);
        if (! $sec->verifyOwnerTotpOrRecovery($v['code'])) {
            $this->audit($request, '2fa_failed', 'owner');
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Kode 2FA tidak valid.'], 422);
            }
            return back()->withErrors(['code' => 'Kode TOTP atau recovery code tidak valid.']);
        }
        $request->session()->put('rois_owner_2fa_verified', true);
        $request->session()->put('rois_sudo_confirmed_at', time());
        $request->session()->regenerate();
        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }
        return redirect()->route('dashboard');
    }

    public function confirmSudo(Request $request, OwnerSecurityService $sec): JsonResponse
    {
        $v = $request->validate([
            'password' => ['nullable', 'string'],
            'code' => ['nullable', 'string', 'max:32'],
        ]);
        $ownerPass = (string) config('services.rois.owner_password', '');
        $ok = false;
        if (! empty($v['password']) && $ownerPass !== '' && hash_equals($ownerPass, $v['password'])) {
            $ok = true;
        } elseif (! empty($v['code']) && $sec->verifyOwnerTotpOrRecovery($v['code'])) {
            $ok = true;
        }
        if (! $ok) {
            return response()->json(['ok' => false, 'message' => 'Password atau kode 2FA salah.'], 422);
        }
        $request->session()->put('rois_sudo_confirmed_at', time());
        return response()->json(['ok' => true, 'expires_in' => 900]);
    }

    public function setupTwoFactor(Request $request, OwnerSecurityService $sec, TotpService $totp): JsonResponse
    {
        $user = $sec->ensureOwnerUser();
        $secret = $totp->generateSecret();
        $request->session()->put('rois_2fa_pending_secret', $secret);
        return response()->json([
            'ok' => true,
            'secret' => $secret,
            'otpauth_uri' => $totp->provisioningUri($secret, $user->email, 'ROIS-OS'),
        ]);
    }

    public function confirmTwoFactor(Request $request, OwnerSecurityService $sec, TotpService $totp): JsonResponse
    {
        $v = $request->validate(['code' => ['required', 'string', 'max:16']]);
        $pending = (string) $request->session()->get('rois_2fa_pending_secret', '');
        if ($pending === '' || ! $totp->verifyCode($pending, $v['code'], 1)) {
            return response()->json(['ok' => false, 'message' => 'Kode TOTP tidak cocok.'], 422);
        }
        $codes = $totp->generateRecoveryCodes(8);
        $user = $sec->ensureOwnerUser();
        $user->two_factor_secret = Crypt::encryptString($pending);
        $user->two_factor_recovery_codes = json_encode($codes['hashed']);
        $user->two_factor_confirmed_at = now('Asia/Jakarta');
        $user->save();
        $request->session()->forget('rois_2fa_pending_secret');
        $request->session()->put('rois_owner_2fa_verified', true);
        $request->session()->put('rois_sudo_confirmed_at', time());
        $this->logAdminAction($request, '2fa_enable', $user->email);
        return response()->json(['ok' => true, 'recovery_codes' => $codes['plain']]);
    }

    public function disableTwoFactor(Request $request, OwnerSecurityService $sec): JsonResponse
    {
        $user = $sec->ensureOwnerUser();
        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->save();
        $this->logAdminAction($request, '2fa_disable', $user->email);
        return response()->json(['ok' => true]);
    }

    public function sessions(Request $request, OwnerSecurityService $sec): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'sessions' => $sec->listActiveSessions($request->session()->getId()),
        ]);
    }

    public function revokeSession(Request $request, OwnerSecurityService $sec, string $id): JsonResponse
    {
        $deleted = $sec->revokeSession($id);
        $this->logAdminAction($request, 'session_revoke', mb_substr($id, 0, 16));
        return response()->json(['ok' => true, 'revoked' => $deleted]);
    }

    public function revokeOtherSessions(Request $request, OwnerSecurityService $sec): JsonResponse
    {
        $deleted = $sec->revokeOtherSessions($request->session()->getId());
        $this->logAdminAction($request, 'session_revoke_others', "count:{$deleted}");
        return response()->json(['ok' => true, 'revoked' => $deleted]);
    }

    public function rotateIcsToken(Request $request, OwnerSecurityService $sec): JsonResponse
    {
        $token = $sec->rotateIcsToken();
        $this->logAdminAction($request, 'ics_token_rotate', 'calendar.ics');
        return response()->json([
            'ok' => true,
            'token' => $token,
            'feed_url' => url('/api/calendar.ics').'?token='.$token,
        ]);
    }
}
