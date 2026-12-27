<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSudoMode
{
    public const TTL_SECONDS = 900;

    public function handle(Request $request, Closure $next): Response
    {
        $confirmedAt = (int) $request->session()->get('rois_sudo_confirmed_at', 0);
        if ($confirmedAt <= 0 || (time() - $confirmedAt) > self::TTL_SECONDS) {
            if ($request->expectsJson() || $request->is('command/api/*') || $request->is('security/*')) {
                return response()->json([
                    'ok' => false,
                    'code' => 'SUDO_REQUIRED',
                    'message' => 'Konfirmasi Sudo diperlukan (berlaku 15 menit).',
                ], 423);
            }
            return redirect('/security/sudo');
        }
        return $next($request);
    }
}
