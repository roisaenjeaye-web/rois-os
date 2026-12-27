<?php
namespace App\Services\Security;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class OwnerSecurityService
{
    public function ownerEmail(): string
    {
        $email = mb_strtolower(trim((string) config('services.sso.mapped_admin_email', '')));
        return $email !== '' ? $email : 'roisalif20@gmail.com';
    }

    public function ensureOwnerUser(): User
    {
        $email = $this->ownerEmail();
        $user = User::query()->where('email', $email)->first();
        if (! $user) {
            $user = User::query()->create([
                'name' => (string) config('services.rois.owner_username', 'rois'),
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
            ]);
        }
        return $user;
    }

    public function isTwoFactorEnabled(): bool
    {
        $user = $this->ensureOwnerUser();
        return ! empty($user->two_factor_secret) && ! empty($user->two_factor_confirmed_at);
    }

    public function verifyOwnerTotpOrRecovery(string $code): bool
    {
        $user = $this->ensureOwnerUser();
        if (empty($user->two_factor_secret)) return false;
        $totp = app(TotpService::class);
        try {
            $secret = Crypt::decryptString((string) $user->two_factor_secret);
        } catch (Throwable) {
            return false;
        }
        if ($totp->verifyCode($secret, $code, 1)) {
            return true;
        }
        $hashed = json_decode((string) ($user->two_factor_recovery_codes ?: '[]'), true) ?: [];
        if ($totp->consumeRecoveryCode($code, $hashed)) {
            $user->two_factor_recovery_codes = json_encode($hashed);
            $user->save();
            return true;
        }
        return false;
    }

    public function getOrCreateIcsToken(): string
    {
        $user = $this->ensureOwnerUser();
        $tok = (string) ($user->ics_feed_token ?? '');
        if (strlen($tok) === 64 && ctype_xdigit($tok)) return $tok;
        $newTok = bin2hex(random_bytes(32));
        $user->ics_feed_token = $newTok;
        $user->save();
        return $newTok;
    }

    public function rotateIcsToken(): string
    {
        $user = $this->ensureOwnerUser();
        $newTok = bin2hex(random_bytes(32));
        $user->ics_feed_token = $newTok;
        $user->save();
        return $newTok;
    }

    /** @return array<int, array<string, mixed>> */
    public function listActiveSessions(string $currentSessionId): array
    {
        $rows = DB::table('sessions')->orderByDesc('last_activity')->limit(50)->get();
        return $rows->map(fn ($r) => [
            'id' => $r->id,
            'ip_address' => $r->ip_address,
            'user_agent' => mb_substr((string) $r->user_agent, 0, 120),
            'last_activity' => date('c', (int) $r->last_activity),
            'is_current' => hash_equals($currentSessionId, (string) $r->id),
        ])->all();
    }

    public function revokeSession(string $sessionId): int
    {
        return DB::table('sessions')->where('id', $sessionId)->delete();
    }

    public function revokeOtherSessions(string $currentSessionId): int
    {
        return DB::table('sessions')->where('id', '!=', $currentSessionId)->delete();
    }
}
