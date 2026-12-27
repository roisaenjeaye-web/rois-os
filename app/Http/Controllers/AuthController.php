<?php
namespace App\Http\Controllers;

use App\Services\Security\OwnerSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    protected function recordAudit(Request $request, string $email, string $eventType, ?string $role = 'owner'): void
    {
        try {
            DB::table('sys_auth_audits')->insert([
                'app_name' => 'rois-os',
                'user_email' => mb_substr($email !== '' ? $email : 'unknown', 0, 191),
                'user_role' => $role, 'event_type' => $eventType,
                'ip_address' => mb_substr((string) ($request->ip() ?? ''), 0, 45),
                'user_agent' => mb_substr((string) ($request->userAgent() ?? ''), 0, 255),
                'meta_json' => json_encode([]), 'created_at' => now('Asia/Jakarta'),
            ]);
        } catch (Throwable) {}
    }

    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('rois_owner_authenticated') === true) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request, OwnerSecurityService $sec): RedirectResponse
    {
        $credentials = $request->validate(['username' => ['required', 'string', 'max:64'], 'password' => ['required', 'string']]);
        $ownerUsername = mb_strtolower(trim((string) config('services.rois.owner_username')));
        $ownerPassword = (string) config('services.rois.owner_password');
        $attemptedUser = mb_strtolower(trim($credentials['username']));
        if ($ownerUsername === '' || $ownerPassword === '' || ! hash_equals($ownerUsername, $attemptedUser) || ! hash_equals($ownerPassword, $credentials['password'])) {
            $this->recordAudit($request, $attemptedUser, 'login_failed', 'unknown');
            return back()->withInput($request->only('username'))->withErrors(['username' => 'Username atau password owner tidak sesuai.']);
        }
        $request->session()->regenerate();
        $request->session()->put('rois_owner_authenticated', true);
        $request->session()->put('rois_owner_username', $ownerUsername);
        $needs2fa = $sec->isTwoFactorEnabled();
        $request->session()->put('rois_owner_2fa_verified', ! $needs2fa);
        $this->recordAudit($request, $ownerUsername, 'login_success', 'owner');
        return redirect()->route($needs2fa ? '2fa.challenge' : 'dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->recordAudit($request, (string) $request->session()->get('rois_owner_username', 'owner'), 'logout', 'owner');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
