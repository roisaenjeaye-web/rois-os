<?php
namespace App\Http\Middleware;

use App\Services\Security\OwnerSecurityService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnerTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app(OwnerSecurityService::class)->isTwoFactorEnabled() && $request->session()->get('rois_owner_2fa_verified') !== true) {
            if ($request->expectsJson() || $request->is('command/api/*')) {
                return response()->json([
                    'ok' => false,
                    'code' => 'TWO_FACTOR_REQUIRED',
                    'message' => 'Verifikasi 2FA TOTP diperlukan.',
                ], 403);
            }
            return redirect('/2fa');
        }
        return $next($request);
    }
}
